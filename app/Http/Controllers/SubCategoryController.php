<?php
namespace App\Http\Controllers;
use App\Models\SubCategory;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class SubCategoryController extends Controller
{
    public function __construct()
    {
        // Catalogue management requires the admin or editor role;
        // plain/self-registered users have no access.
        $this->middleware('role:admin|editor');
    }
    public function index()
    {
        $data = SubCategory::with('category')->orderBy('name')->paginate(10);
        return view('admin.subcategory.index', compact('data'));
    }
    public function create()
    {
        $categories = \App\Models\Category::orderBy('name')->get();
        return view('admin.subcategory.create', compact('categories'));
    }
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|max:255', 'category_id' => 'required|exists:categories,id']);
        $item = new SubCategory();
        $item->name = $request->name;
        $item->slug = $this->uniqueSlug($request->name);
        $item->category_id = $request->category_id;
        $item->save();
        ActivityLog::record('SubCategory.create', $item->name);
        return redirect()->route('admin.subcategory.index')->with('success', 'SubCategory created successfully.');
    }
    public function edit($id)
    {
        $data = SubCategory::findOrFail($id);
        $categories = \App\Models\Category::orderBy('name')->get();
        return view('admin.subcategory.edit', compact('data', 'categories'));
    }
    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|max:255', 'category_id' => 'required|exists:categories,id']);
        $item = SubCategory::findOrFail($id);
        $item->name = $request->name;
        $item->slug = $this->uniqueSlug($request->name, $item->id);
        $item->category_id = $request->category_id;
        $item->save();
        ActivityLog::record('SubCategory.update', $item->name);
        return redirect()->route('admin.subcategory.index')->with('success', 'SubCategory updated successfully.');
    }
    public function destroy($id)
    {
        $item = SubCategory::findOrFail($id);
        $name = $item->name;
        $item->delete();
        ActivityLog::record('SubCategory.delete', $name);
        return redirect()->route('admin.subcategory.index')->with('success', 'SubCategory deleted successfully.');
    }
    public function show($id) { return redirect()->route('admin.subcategory.index'); }
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base; $i = 2;
        while (SubCategory::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
