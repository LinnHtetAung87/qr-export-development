<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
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
        $data = Product::with('productImages')->orderBy('id', 'DESC')->paginate(5);
        view()->share('data', $data);
    }

    public function index()
    {
        return view('admin.products.index');
    }

    public function create()
    {
        return view('admin.products.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'price' => 'required|numeric|min:0',
            'currency' => 'required',
            'images.*' => 'nullable|image|max:5120',
        ]);

        $product = new Product();
        $product->uuid = Uuid::uuid4()->toString();
        $product->name = $request->name;
        $product->price = $request->price;
        $product->currency = $request->currency;
        $product->product_pdf = $this->uniqueProductPdfNumber();
        $product->save();

        $this->saveImages($request, $product);

        return redirect()->route('admin.product.index')->with('success', 'Product created successfully.');
    }

    public function edit($uuid)
    {
        $data = Product::with('productImages')->where('uuid', $uuid)->firstOrFail();
        return view('admin.products.edit', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable',
            'images.*' => 'nullable|image|max:5120',
        ]);

        $product = Product::where('uuid', $request->uuid)->first()
            ?? Product::findOrFail($id);
        $product->name = $request->name;
        $product->price = $request->price;
        if ($request->filled('currency')) {
            $product->currency = $request->currency;
        }
        $product->save();

        $this->saveImages($request, $product);

        return redirect()->route('admin.product.index')->with('success', 'Product updated successfully');
    }

    public function destroy($uuid)
    {
        $product = Product::with('productImages')->where('uuid', $uuid)->first();
        if (! $product) {
            return redirect()->route('admin.product.index')->with('error', 'Product not found!');
        }
        foreach ($product->productImages as $image) {
            Storage::disk('public')->delete($image->image);
        }
        $product->delete();

        return redirect()->route('admin.product.index')->with('success', 'Product deleted successfully.');
    }

    public function removeImage($id)
    {
        $image = ProductImage::findOrFail($id);
        Storage::disk('public')->delete($image->image);
        $image->delete();

        return back()->with('success', 'Image removed successfully.');
    }

    public function generatePDF($uuid)
    {
        $product = Product::where('uuid', $uuid)->firstOrFail();
        $date = Carbon::parse($product->created_at)->format('d-M-Y');
        $imagePath = public_path('admin/dist/img/phplogo.png');
        $generate_url = config('app.url') . '/qr/' . $product->id;
        $qrCode = QrCode::size(100)->generate($generate_url);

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
                'notosansmyanmar' => [
                    'R' => 'NotoSansMyanmar-Regular.ttf',
                    'B' => 'NotoSansMyanmar-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'notosansmyanmar',
            'tempDir' => storage_path('app/mpdf'),
        ]);
        $mpdf->WriteHTML($html);

        return response($mpdf->Output($fileName, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function saveImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }
        foreach ($request->file('images') as $file) {
            $path = $file->store('products', 'public');
            ProductImage::create([
                'product_id' => $product->id,
                'image' => $path,
            ]);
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
