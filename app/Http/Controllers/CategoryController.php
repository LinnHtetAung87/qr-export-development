<?php
namespace App\Http\Controllers;
use App\Models\Category;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class CategoryController extends Controller
{
    public function __construct()
    {
        // Catalogue management requires the admin or editor role;
        // plain/self-registered users have no access.
        $this->middleware('role:admin|editor');
    }
    public function index()
    {
        $data = Category::orderBy('name')->paginate(10);
        return view('admin.category.index', compact('data'));
    }
    public function create()
    {
        
        return view('admin.category.create');
    }
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|max:255']);
        $item = new Category();
        $item->name = $request->name;
        $item->slug = $this->uniqueSlug($request->name);
        
        $item->save();
        ActivityLog::record('Category.create', $item->name);
        return redirect()->route('admin.category.index')->with('success', 'Category created successfully.');
    }
    public function edit($id)
    {
        $data = Category::findOrFail($id);
        
        return view('admin.category.edit', compact('data'));
    }
    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|max:255']);
        $item = Category::findOrFail($id);
        $item->name = $request->name;
        $item->slug = $this->uniqueSlug($request->name, $item->id);
        
        $item->save();
        ActivityLog::record('Category.update', $item->name);
        return redirect()->route('admin.category.index')->with('success', 'Category updated successfully.');
    }
    public function destroy($id)
    {
        $item = Category::findOrFail($id);
        $name = $item->name;
        $item->delete();
        ActivityLog::record('Category.delete', $name);
        return redirect()->route('admin.category.index')->with('success', 'Category deleted successfully.');
    }
    public function show($id) { return redirect()->route('admin.category.index'); }
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base; $i = 2;
        while (Category::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
