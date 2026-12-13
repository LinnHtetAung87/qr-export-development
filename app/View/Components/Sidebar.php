<?php
namespace App\View\Components;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
class Sidebar extends Component
{
    public function __construct()
    {
        $counts = Cache::remember('sidebar_counts', 60, function () {
            return [
                'userCount' => User::count(),
                'RoleCount' => Role::count(),
                'PermissionCount' => Permission::count(),
                'ProductCount' => Product::count(),
                'CategoryCount' => Category::count(),
                'SubCategoryCount' => SubCategory::count(),
                'CollectionCount' => Collection::count(),
            ];
        });
        foreach ($counts as $key => $value) {
            view()->share($key, $value);
        }
    }
    public function render(): View|Closure|string
    {
        return view('components.sidebar');
    }
}
