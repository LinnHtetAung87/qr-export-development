<x-admin>
    @section('title'){{ 'Sub Category' }}@endsection
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Sub Category Table</h3>
            <div class="card-tools"><a href="{{ route('admin.subcategory.create') }}" class="btn btn-sm btn-info">{{ __('admin.new') }}</a></div>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped">
                <thead><tr><th>No.</th><th>{{ __('admin.name') }}</th><th>Slug</th><th>Category</th><th>Products</th><th colspan="2">{{ __('admin.action') }}</th></tr></thead>
                <tbody>
                    @forelse ($data as $index => $item)
                        <tr>
                            <td>{{ $data->firstItem() + $index }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->slug }}</td>
                            <td>{{ $item->category ? $item->category->name : '-' }}</td>
                            <td>{{ $item->products()->count() }}</td>
                            <td><a href="{{ route('admin.subcategory.edit', $item->id) }}" class="btn btn-sm btn-primary"><i class="far fa-edit"></i></a></td>
                            <td>
                                <form action="{{ route('admin.subcategory.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Are sure want to delete?')">
                                    @method('DELETE') @csrf
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center bg-danger">Sub Category not created</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $data->links() }}</div>
    </div>
</x-admin>
