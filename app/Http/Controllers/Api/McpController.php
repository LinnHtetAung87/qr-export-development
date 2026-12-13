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

/**
 * MCP server (public, read-only): POST /api/mcp
 * JSON-RPC tools/list and tools/call. User data is counts only —
 * no emails or passwords are ever returned.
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
                'description' => 'Recent admin activity log entries (action, description, time; no user emails).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'description' => 'Max entries, 1-100, default 20.'],
                    ],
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
                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'price' => $p->price !== null ? (float) $p->price : null,
                        'currency' => $p->currency,
                        'category' => $p->category ? $p->category->name : null,
                        'subCategory' => $p->subCategory ? $p->subCategory->name : null,
                        'collection' => $p->collection ? $p->collection->name : null,
                        'hasImage' => !empty($p->image),
                    ];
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

            default:
                throw new \BadMethodCallException('Unknown tool: ' . (string) $name);
        }
    }
}
