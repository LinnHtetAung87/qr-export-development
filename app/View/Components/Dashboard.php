<?php
namespace App\View\Components;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
class Dashboard extends Component
{
    public function __construct()
    {
        $stats = Cache::remember('dashboard_stats', 60, function () {
            return [
                'user' => User::count(),
                'product' => Product::count(),
                'category' => Category::count(),
                'collection' => Collection::count(),
                'totalsByCurrency' => Product::selectRaw('currency, SUM(price) as total, COUNT(*) as cnt')
                    ->groupBy('currency')->orderBy('currency')->get(),
                'perCategory' => Category::withCount('products')->orderByDesc('products_count')->get(),
                'recentProducts' => Product::with('category')->latest()->limit(5)->get(),
            ];
        });
        foreach ($stats as $key => $value) {
            view()->share($key, $value);
        }
    }
    public function render(): View|Closure|string
    {
        return view('components.dashboard');
    }
}
