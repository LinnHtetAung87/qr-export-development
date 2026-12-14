<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SubCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Ramsey\Uuid\Uuid;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ProductController extends Controller
{
    public function __construct()
    {
        // Catalogue management requires the admin or editor role;
        // plain/self-registered users have no access.
        $this->middleware('role:admin|editor');
    }
    public function index(Request $request)
    {
        // Exclude the large image_data column; image_mime alone tells
        // the view URL accessor to use the DB serving route.
        $query = Product::with([
            'productImages' => function ($q) {
                $q->select('id', 'product_id', 'image', 'image_mime');
            },
            'category', 'subCategory', 'collection',
        ]);
        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)->orWhere('uuid', 'like', $term);
            });
        }
        if ($request->filled('currency')) {
            $query->where('currency', $request->currency);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        $sort = in_array($request->sort, ['name', 'price', 'created_at']) ? $request->sort : 'created_at';
        $direction = $request->direction === 'asc' ? 'asc' : 'desc';
        $data = $query->orderBy($sort, $direction)->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();
        return view('admin.products.index', compact('data', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $subCategories = SubCategory::orderBy('name')->get();
        $collections = Collection::orderBy('name')->get();
        return view('admin.products.create', compact('categories', 'subCategories', 'collections'));
    }

    public function exportCsv()
    {
        $products = Product::with('category')->orderBy('id')->get();
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['name', 'price', 'currency', 'category', 'uuid', 'created_at']);
        foreach ($products as $product) {
            fputcsv($handle, [$product->name, $product->price, $product->currency,
                $product->category ? $product->category->name : '', $product->uuid, $product->created_at]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        ActivityLog::record('product.export', $products->count() . ' products');
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products.csv"',
        ]);
    }

    public function importCsv(Request $request)
    {
        $request->validate(['csv_file' => 'required|file|max:5120']);
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        $map = [];
        foreach ((array) $header as $i => $col) {
            $map[strtolower(trim($col))] = $i;
        }
        $created = 0; $skipped = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $name = isset($map['name'], $row[$map['name']]) ? trim($row[$map['name']]) : '';
            $price = isset($map['price'], $row[$map['price']]) ? trim($row[$map['price']]) : '';
            if ($name === '' || ! is_numeric($price)) { $skipped++; continue; }
            $product = new Product();
            $product->uuid = Uuid::uuid4()->toString();
            $product->name = $name;
            $product->price = $price;
            $product->currency = isset($map['currency'], $row[$map['currency']]) && trim($row[$map['currency']]) !== ''
                ? trim($row[$map['currency']]) : 'MMK';
            if (isset($map['category'], $row[$map['category']]) && trim($row[$map['category']]) !== '') {
                $catName = trim($row[$map['category']]);
                $category = Category::firstOrCreate(
                    ['slug' => \Illuminate\Support\Str::slug($catName) ?: 'category'],
                    ['name' => $catName]
                );
                $product->category_id = $category->id;
            }
            $product->product_pdf = $this->uniqueProductPdfNumber();
            $product->save();
            $created++;
        }
        fclose($handle);
        ActivityLog::record('product.import', $created . ' created, ' . $skipped . ' skipped');
        return redirect()->route('admin.product.index')
            ->with('success', "CSV import done: {$created} created, {$skipped} skipped.");
    }

    public function labels(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        $products = Product::whereIn('id', $request->ids)->orderBy('name')->get();
        foreach ($products as $product) {
            $product->qr_svg = base64_encode(QrCode::format('svg')->size(120)
                ->generate(config('app.url') . '/qr/' . $product->id));
        }
        $html = view('admin.products.labels', compact('products'))->render();
        ActivityLog::record('product.labels', $products->count() . ' labels');
        return $this->burmesePdf($html, 'qr-labels.pdf');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'price' => 'required|numeric|min:0',
            'currency' => 'required',
            'category_id' => 'nullable|exists:categories,id',
            'sub_category_id' => 'nullable|exists:sub_categories,id',
            'collection_id' => 'nullable|exists:collections,id',
            'images.*' => 'nullable|image|max:5120',
        ]);

        $product = new Product();
        $product->uuid = Uuid::uuid4()->toString();
        $product->name = $request->name;
        $product->price = $request->price;
        $product->currency = $request->currency;
        $product->category_id = $request->category_id ?: null;
        $product->sub_category_id = $request->sub_category_id ?: null;
        $product->collection_id = $request->collection_id ?: null;
        $product->product_pdf = $this->uniqueProductPdfNumber();
        $product->save();

        $this->saveImages($request, $product);
        ActivityLog::record('product.create', $product->name);

        return redirect()->route('admin.product.index')->with('success', 'Product created successfully.');
    }

    public function edit($uuid)
    {
        $data = Product::with(['productImages' => function ($q) {
            $q->select('id', 'product_id', 'image', 'image_mime');
        }])->where('uuid', $uuid)->firstOrFail();
        $categories = Category::orderBy('name')->get();
        $subCategories = SubCategory::orderBy('name')->get();
        $collections = Collection::orderBy('name')->get();
        return view('admin.products.edit', compact('data', 'categories', 'subCategories', 'collections'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable',
            'category_id' => 'nullable|exists:categories,id',
            'sub_category_id' => 'nullable|exists:sub_categories,id',
            'collection_id' => 'nullable|exists:collections,id',
            'images.*' => 'nullable|image|max:5120',
        ]);

        $product = Product::where('uuid', $request->uuid)->first()
            ?? Product::findOrFail($id);
        $product->name = $request->name;
        $product->price = $request->price;
        if ($request->filled('currency')) {
            $product->currency = $request->currency;
        }
        $product->category_id = $request->category_id ?: null;
        $product->sub_category_id = $request->sub_category_id ?: null;
        $product->collection_id = $request->collection_id ?: null;
        $product->save();

        $this->saveImages($request, $product);
        ActivityLog::record('product.update', $product->name);

        return redirect()->route('admin.product.index')->with('success', 'Product updated successfully');
    }

    public function destroy($uuid)
    {
        $product = Product::with(['productImages' => function ($q) {
            $q->select('id', 'product_id', 'image', 'image_mime');
        }])->where('uuid', $uuid)->first();
        if (! $product) {
            return redirect()->route('admin.product.index')->with('error', 'Product not found!');
        }
        foreach ($product->productImages as $image) {
            // DB-stored images are removed with their row (cascade);
            // only legacy rows have a file on disk to clean up.
            $this->deleteLegacyImageFile($image);
        }
        $name = $product->name;
        $product->delete();
        ActivityLog::record('product.delete', $name);

        return redirect()->route('admin.product.index')->with('success', 'Product deleted successfully.');
    }

    public function removeImage($id)
    {
        // Skip selecting image_data; it is not needed to delete the row.
        $image = ProductImage::select('id', 'product_id', 'image', 'image_mime')
            ->findOrFail($id);
        $this->deleteLegacyImageFile($image);
        $image->delete();

        return back()->with('success', 'Image removed successfully.');
    }

    /**
     * Serve a product image by id. New uploads are decoded from the
     * base64 payload stored in the database; rows created before the
     * image_data migration fall back to their file on the public
     * disk. Behind the same admin|editor role as the rest of this
     * controller (constructor middleware), so <img> tags in the
     * admin views work via the session cookie.
     */
    public function showImage($id)
    {
        $image = ProductImage::findOrFail($id);

        if (! empty($image->image_data)) {
            $binary = base64_decode($image->image_data, true);
            if ($binary === false || $binary === '') {
                abort(404);
            }
            $mime = $image->image_mime ?: 'application/octet-stream';
            if (! str_starts_with($mime, 'image/')) {
                $mime = 'application/octet-stream';
            }
            // A row's bytes never change (a new upload is a new row),
            // so the response can be cached hard, keyed by ETag.
            $etag = '"' . hash('sha256', $image->image_data) . '"';
            $headers = [
                'Content-Type' => $mime,
                'Content-Length' => strlen($binary),
                'Content-Disposition' => 'inline; filename="' . basename((string) $image->image) . '"',
                'Cache-Control' => 'private, max-age=31536000, immutable',
                'ETag' => $etag,
                'X-Content-Type-Options' => 'nosniff',
                // Neutralises script in uploaded SVGs opened directly.
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ];
            if (request()->header('If-None-Match') === $etag) {
                return response('', 304, $headers);
            }

            return response($binary, 200, $headers);
        }

        // Legacy row: image holds a path on the public disk.
        if ($image->image && Storage::disk('public')->exists($image->image)) {
            return Storage::disk('public')->response($image->image, null, [
                'Cache-Control' => 'private, max-age=86400',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ]);
        }

        abort(404);
    }

    public function generatePDF($uuid)
    {
        $product = Product::where('uuid', $uuid)->firstOrFail();
        $date = Carbon::parse($product->created_at)->format('d-M-Y');
        $imagePath = public_path('admin/dist/img/phplogo.png');
        $generate_url = config('app.url') . '/qr/' . $product->id;
        $qrCode = QrCode::format('svg')->size(140)->generate($generate_url);

        $html = view('admin.products.pdf', compact('product', 'date', 'imagePath', 'qrCode'))->render();

        return $this->burmesePdf($html, $product->uuid . '.pdf');
    }

    public function product_pdf($uuid)
    {
        $product = Product::where('uuid', $uuid)->firstOrFail();
        $qrcode = base64_encode(QrCode::format('svg')->size(200)->errorCorrection('H')->generate($product->uuid));
        $data = [
            'product' => $product,
            'qrcode' => $qrcode,
        ];
        $html = view('admin.pdf.product-pdf', $data)->render();
        $fileName = sprintf('product[%s].pdf', $uuid);

        return $this->burmesePdf($html, $fileName);
    }

    /**
     * mPDF shapes Burmese (Myanmar) script correctly; DomPDF does not.
     */
    private function burmesePdf(string $html, string $fileName)
    {
        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];
        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdf = new Mpdf([
            'fontDir' => array_merge($fontDirs, [public_path('fonts')]),
            'fontdata' => $fontData + [
                'padauk' => [
                    'R' => 'Padauk-book.ttf',
                    'B' => 'Padauk-book.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'padauk',
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->WriteHTML($html);

        return response($mpdf->Output($fileName, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Store uploaded images in the database (base64 + mime) instead
     * of the ephemeral container disk, so they survive redeploys.
     * Used by both store() and update(). The `image` column keeps a
     * generated filename for display/download naming; no file is
     * written to disk for new uploads.
     */
    private function saveImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }
        foreach ($request->file('images') as $file) {
            if (! $file->isValid()) {
                continue;
            }
            $contents = file_get_contents($file->getRealPath());
            if ($contents === false || $contents === '') {
                continue;
            }
            $extension = $file->guessExtension()
                ?: $file->getClientOriginalExtension()
                ?: 'bin';
            $extension = preg_replace('/[^A-Za-z0-9]/', '', $extension) ?: 'bin';
            ProductImage::create([
                'product_id' => $product->id,
                'image' => 'products/' . Uuid::uuid4()->toString() . '.' . strtolower($extension),
                'image_data' => base64_encode($contents),
                'image_mime' => $file->getMimeType() ?: 'application/octet-stream',
            ]);
        }
    }

    /**
     * Delete the on-disk file for a legacy (pre-image_data) row.
     * DB-stored rows have no file; deleting their row is enough.
     */
    private function deleteLegacyImageFile(ProductImage $image): void
    {
        if (! $image->hasStoredData() && $image->image) {
            Storage::disk('public')->delete($image->image);
        }
    }

    private function uniqueProductPdfNumber(): int
    {
        do {
            $number = mt_rand(1000000000, 9999999999);
        } while (Product::where('product_pdf', $number)->exists());

        return $number;
    }
}
