<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * MCP server: POST /api/mcp
 * JSON-RPC tools/list and tools/call. Read tools are public; write
 * tools (create_product, create_category, delete_product) and
 * get_activity_log require the
 * x-admin-password header to match env('ADMIN_PASSWORD') and fail
 * closed (-32001) when that env var is unset/empty. User data is
 * counts only — no emails or passwords are ever returned.
 */
class McpController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $method = $request->input('method');

        if ($method === 'tools/list') {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => ['tools' => $this->tools()],
            ]);
        }

        if ($method !== 'tools/call') {
            return $this->rpcError($id, -32601, 'Unknown method');
        }

        $name = $request->input('params.name');
        $args = $request->input('params.arguments');
        if (!is_array($args)) {
            $args = [];
        }

        if (in_array($name, ['create_product', 'create_category', 'delete_product', 'get_activity_log'], true)
            && !$this->isAdmin($request)) {
            return $this->rpcError($id, -32001, 'unauthorized: valid x-admin-password header required');
        }

        try {
            $data = $this->callTool($name, $args);
        } catch (\InvalidArgumentException $e) {
            return $this->rpcError($id, -32602, $e->getMessage());
        } catch (\BadMethodCallException $e) {
            return $this->rpcError($id, -32601, $e->getMessage());
        } catch (\Throwable $e) {
            return $this->rpcError($id, -32000, 'server error');
        }

        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => [
                'content' => [
                    ['type' => 'text', 'text' => json_encode($data, JSON_PRETTY_PRINT)],
                ],
            ],
        ]);
    }

    private function rpcError($id, int $code, string $message): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => ['code' => $code, 'message' => $message],
        ]);
    }

    private function isAdmin(Request $request): bool
    {
        $expected = env('ADMIN_PASSWORD');
        if (!is_string($expected) || $expected === '') {
            return false;
        }
        $provided = $request->header('x-admin-password');
        if (!is_string($provided) || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    private function productData(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'price' => $p->price !== null ? (float) $p->price : null,
            'currency' => $p->currency,
            'categoryId' => $p->category_id !== null ? (int) $p->category_id : null,
            'category' => $p->category ? $p->category->name : null,
            'subCategoryId' => $p->sub_category_id !== null ? (int) $p->sub_category_id : null,
            'subCategory' => $p->subCategory ? $p->subCategory->name : null,
            'collectionId' => $p->collection_id !== null ? (int) $p->collection_id : null,
            'collection' => $p->collection ? $p->collection->name : null,
            'hasImage' => !empty($p->image),
            'createdAt' => $p->created_at ? $p->created_at->toIso8601String() : null,
            'updatedAt' => $p->updated_at ? $p->updated_at->toIso8601String() : null,
        ];
    }

    private function requiredId(array $args): int
    {
        $id = $args['id'] ?? null;
        if (!is_numeric($id) || (int) $id < 1) {
            throw new \InvalidArgumentException('id is required and must be a positive integer');
        }

        return (int) $id;
    }

    private function requiredName(array $args): string
    {
        $name = isset($args['name']) && is_string($args['name']) ? trim($args['name']) : '';
        if ($name === '' || strlen($name) > 255) {
            throw new \InvalidArgumentException('name is required (1-255 chars)');
        }

        return $name;
    }

    private function tools(): array
    {
        $noArgs = ['type' => 'object', 'properties' => new \stdClass()];

        return [
            [
                'name' => 'get_stats',
                'description' => 'Counts of products, categories, sub-categories, collections and users (counts only).',
                'inputSchema' => $noArgs,
            ],
            [
                'name' => 'list_products',
                'description' => 'List products with category/collection names; optional search text.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Search product name.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max products, 1-100, default 20.'],
                    ],
                ],
            ],
            [
                'name' => 'list_categories',
                'description' => 'List categories and sub-categories with product counts.',
                'inputSchema' => $noArgs,
            ],
            [
                'name' => 'list_collections',
                'description' => 'List collections with product counts.',
                'inputSchema' => $noArgs,
            ],
            [
                'name' => 'get_activity_log',
                'description' => 'Recent admin activity log entries (action, description, time; no user emails). Requires x-admin-password header.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'description' => 'Max entries, 1-100, default 20.'],
                    ],
                ],
            ],
            [
                'name' => 'get_product',
                'description' => 'Get one product by id, with category/sub-category/collection names and ids.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Product id.'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'create_product',
                'description' => 'Create a product. WRITE: requires x-admin-password header. Currency defaults to MMK.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Product name.'],
                        'price' => ['type' => 'number', 'description' => 'Price, >= 0.'],
                        'currency' => ['type' => 'string', 'description' => 'Currency code, default MMK.'],
                        'category_id' => ['type' => 'integer', 'description' => 'Existing category id (optional).'],
                    ],
                    'required' => ['name', 'price'],
                ],
            ],
            [
                'name' => 'create_category',
                'description' => 'Create a category (slug auto-generated, made unique). WRITE: requires x-admin-password header.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => 'Category name.'],
                    ],
                    'required' => ['name'],
                ],
            ],
            [
                'name' => 'delete_product',
                'description' => 'Delete a product by id (including its uploaded images). WRITE: requires x-admin-password header.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Product id.'],
                    ],
                    'required' => ['id'],
                ],
            ],
        ];
    }

    private function limitOf($value, int $default): int
    {
        $n = is_numeric($value) ? (int) $value : $default;
        if ($n < 1) {
            $n = $default;
        }

        return min($n, 100);
    }

    private function callTool($name, array $args): array
    {
        switch ($name) {
            case 'get_stats':
                return [
                    'products' => Product::count(),
                    'categories' => Category::count(),
                    'subCategories' => SubCategory::count(),
                    'collections' => Collection::count(),
                    'users' => User::count(),
                ];

            case 'list_products':
                $query = Product::with(['category', 'subCategory', 'collection'])
                    ->orderByDesc('id');
                $search = isset($args['search']) && is_string($args['search'])
                    ? trim($args['search']) : '';
                if ($search !== '') {
                    $query->where('name', 'like', '%' . $search . '%');
                }
                $products = $query->limit($this->limitOf($args['limit'] ?? null, 20))->get();

                return ['products' => $products->map(function ($p) {
                    return $this->productData($p);
                })->all()];

            case 'list_categories':
                return [
                    'categories' => Category::withCount('products')->orderBy('name')->get()
                        ->map(function ($c) {
                            return ['id' => $c->id, 'name' => $c->name,
                                'slug' => $c->slug, 'products' => $c->products_count];
                        })->all(),
                    'subCategories' => SubCategory::withCount('products')->orderBy('name')->get()
                        ->map(function ($c) {
                            return ['id' => $c->id, 'name' => $c->name,
                                'slug' => $c->slug, 'products' => $c->products_count,
                                'categoryId' => $c->category_id ?? null];
                        })->all(),
                ];

            case 'list_collections':
                return ['collections' => Collection::withCount('products')->orderBy('name')->get()
                    ->map(function ($c) {
                        return ['id' => $c->id, 'name' => $c->name,
                            'slug' => $c->slug, 'products' => $c->products_count];
                    })->all()];

            case 'get_activity_log':
                if (!Schema::hasTable('activity_logs')) {
                    return ['entries' => []];
                }
                $entries = ActivityLog::orderByDesc('id')
                    ->limit($this->limitOf($args['limit'] ?? null, 20))->get();

                return ['entries' => $entries->map(function ($e) {
                    return [
                        'action' => $e->action,
                        'description' => $e->description,
                        'time' => $e->created_at ? $e->created_at->toIso8601String() : null,
                    ];
                })->all()];

            case 'get_product':
                $product = Product::with(['category', 'subCategory', 'collection'])
                    ->find($this->requiredId($args));
                if (!$product) {
                    throw new \InvalidArgumentException('product not found');
                }

                return ['product' => $this->productData($product)];

            case 'create_product':
                $name = $this->requiredName($args);
                if (!isset($args['price']) || !is_numeric($args['price']) || (float) $args['price'] < 0) {
                    throw new \InvalidArgumentException('price is required and must be a number >= 0');
                }
                $currency = isset($args['currency']) && is_string($args['currency'])
                    && trim($args['currency']) !== '' ? trim($args['currency']) : 'MMK';
                if (strlen($currency) > 20) {
                    throw new \InvalidArgumentException('currency must be at most 20 chars');
                }
                $categoryId = null;
                if (isset($args['category_id']) && $args['category_id'] !== null && $args['category_id'] !== '') {
                    if (!is_numeric($args['category_id']) || (int) $args['category_id'] < 1) {
                        throw new \InvalidArgumentException('category_id must be a positive integer');
                    }
                    $categoryId = (int) $args['category_id'];
                    if (!Category::where('id', $categoryId)->exists()) {
                        throw new \InvalidArgumentException('category_id not found: ' . $categoryId);
                    }
                }
                $product = new Product();
                $product->uuid = (string) Str::uuid();
                $product->name = $name;
                $product->price = (float) $args['price'];
                $product->currency = $currency;
                $product->category_id = $categoryId;
                do {
                    $pdfNumber = mt_rand(1000000000, 9999999999);
                } while (Product::where('product_pdf', $pdfNumber)->exists());
                $product->product_pdf = $pdfNumber;
                $product->save();
                $product->load(['category', 'subCategory', 'collection']);
                ActivityLog::record('product.create', $product->name . ' (via MCP)');

                return ['created' => true, 'product' => $this->productData($product)];

            case 'create_category':
                $name = $this->requiredName($args);
                $base = Str::slug($name) ?: 'item';
                $slug = $base;
                $i = 2;
                while (Category::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $category = Category::create(['name' => $name, 'slug' => $slug]);
                ActivityLog::record('category.create', $category->name . ' (via MCP)');

                return ['created' => true, 'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ]];

            case 'delete_product':
                $product = Product::with('productImages')->find($this->requiredId($args));
                if (!$product) {
                    throw new \InvalidArgumentException('product not found');
                }
                $deleted = ['id' => $product->id, 'name' => $product->name];
                foreach ($product->productImages as $image) {
                    Storage::disk('public')->delete($image->image);
                }
                $product->delete();
                ActivityLog::record('product.delete', $deleted['name'] . ' (via MCP)');

                return ['deleted' => true, 'product' => $deleted];

            default:
                throw new \BadMethodCallException('Unknown tool: ' . (string) $name);
        }
    }
}
