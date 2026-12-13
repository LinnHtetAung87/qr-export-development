<?php
namespace App\Http\Controllers;
use App\Models\Collection;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class CollectionController extends Controller
{
    public function __construct()
    {
        // Catalogue management requires the admin or editor role;
        // plain/self-registered users have no access.
        $this->middleware('role:admin|editor');
    }
    public function index()
    {
        $data = Collection::orderBy('name')->paginate(10);
        return view('admin.collection.index', compact('data'));
    }
    public function create()
    {
        
        return view('admin.collection.create');
    }
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|max:255']);
        $item = new Collection();
        $item->name = $request->name;
        $item->slug = $this->uniqueSlug($request->name);
        
        $item->save();
        ActivityLog::record('Collection.create', $item->name);
        return redirect()->route('admin.collection.index')->with('success', 'Collection created successfully.');
    }
    public function edit($id)
    {
        $data = Collection::findOrFail($id);
        
        return view('admin.collection.edit', compact('data'));
    }
    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|max:255']);
        $item = Collection::findOrFail($id);
        $item->name = $request->name;
        $item->slug = $this->uniqueSlug($request->name, $item->id);
        
        $item->save();
        ActivityLog::record('Collection.update', $item->name);
        return redirect()->route('admin.collection.index')->with('success', 'Collection updated successfully.');
    }
    public function destroy($id)
    {
        $item = Collection::findOrFail($id);
        $name = $item->name;
        $item->delete();
        ActivityLog::record('Collection.delete', $name);
        return redirect()->route('admin.collection.index')->with('success', 'Collection deleted successfully.');
    }
    public function show($id) { return redirect()->route('admin.collection.index'); }
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base; $i = 2;
        while (Collection::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
