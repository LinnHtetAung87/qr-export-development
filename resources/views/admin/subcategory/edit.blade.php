<x-admin>
    @section('title'){{ 'Edit Sub Category' }}@endsection
    <div class="row justify-content-center"><div class="col-md-8"><div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Sub Category</h3>
            <div class="card-tools"><a href="{{ route('admin.subcategory.index') }}" class="btn btn-info btn-sm">Back</a></div>
        </div>
        <form action="{{ route('admin.subcategory.update', $data->id) }}" method="POST">
            @csrf @method('PUT')
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">{{ __('admin.name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $data->name) }}" class="form-control" required>
                    @error('name')<span class="text-danger">{{ $message }}</span>@enderror
                </div>
                                    <div class="form-group">
                                        <label class="form-label">Category</label>
                                        <select name="category_id" class="form-control" required>
                                            <option value="">Select category</option>
                                            @foreach ($categories as $cat)
                                                <option value="{{ $cat->id }}" @selected(old('category_id', $data->category_id ?? null) == $cat->id)>{{ $cat->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('category_id')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>
            </div>
            <div class="card-footer"><button type="submit" class="btn btn-primary float-right">Save</button></div>
        </form>
    </div></div></div>
</x-admin>
