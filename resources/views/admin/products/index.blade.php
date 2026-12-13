<x-admin>
    @section('title'){{ __('admin.products') }}@endsection
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('admin.product_table') }}</h3>
            <div class="card-tools">
                <a href="{{ route('admin.product.export') }}" class="btn btn-sm btn-success">{{ __('admin.export_csv') }}</a>
                <a href="{{ route('admin.product.create') }}" class="btn btn-sm btn-info">{{ __('admin.new') }}</a>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.product.index') }}" class="form-inline mb-3">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control mr-2" placeholder="{{ __('admin.search') }} name / uuid">
                <select name="currency" class="form-control mr-2">
                    <option value="">{{ __('admin.currency') }}</option>
                    @foreach (config('constant.currency') as $key => $value)
                        <option value="{{ $key }}" @selected(request('currency') === $key)>{{ $key }}</option>
                    @endforeach
                </select>
                <select name="category_id" class="form-control mr-2">
                    <option value="">{{ __('admin.category') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <select name="sort" class="form-control mr-2">
                    <option value="created_at" @selected(request('sort') === 'created_at')>Created</option>
                    <option value="name" @selected(request('sort') === 'name')>{{ __('admin.name') }}</option>
                    <option value="price" @selected(request('sort') === 'price')>{{ __('admin.price') }}</option>
                </select>
                <select name="direction" class="form-control mr-2">
                    <option value="desc" @selected(request('direction') !== 'asc')>Desc</option>
                    <option value="asc" @selected(request('direction') === 'asc')>Asc</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.search') }}</button>
                <a href="{{ route('admin.product.index') }}" class="btn btn-secondary btn-sm ml-1">Reset</a>
            </form>
            <form method="POST" action="{{ route('admin.product.import') }}" enctype="multipart/form-data" class="form-inline mb-3">
                @csrf
                <input type="file" name="csv_file" accept=".csv" class="form-control mr-2" required>
                <button type="submit" class="btn btn-warning btn-sm">{{ __('admin.import_csv') }}</button>
                <small class="text-muted ml-2">CSV columns: name, price, currency, category</small>
            </form>
        </div>
        <form method="POST" action="{{ route('admin.product.labels') }}">
            @csrf
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th><input type="checkbox" onclick="document.querySelectorAll('.label-check').forEach(c => c.checked = this.checked)"></th>
                            <th>No.</th><th>Image</th><th>{{ __('admin.name') }}</th>
                            <th>{{ __('admin.category') }}</th><th>{{ __('admin.price') }}</th>
                            <th>{{ __('admin.currency') }}</th><th>Barcode</th>
                            <th>Created At</th><th colspan="3">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $index => $product)
                            <tr>
                                <td><input type="checkbox" class="label-check" name="ids[]" value="{{ $product->id }}"></td>
                                <td>{{ $data->firstItem() + $index }}</td>
                                <td>
                                    @if ($product->productImages->first())
                                        <img src="{{ asset('storage/' . $product->productImages->first()->image) }}" width="60" class="img-thumbnail" alt="">
                                    @else
                                        <span class="text-muted">No image</span>
                                    @endif
                                </td>
                                <td>{{ $product->name }}<br><small class="text-muted">{{ $product->uuid }}</small></td>
                                <td>{{ $product->category ? $product->category->name : '-' }}</td>
                                <td>{{ $product->price }}</td>
                                <td>{{ $product->currency }}</td>
                                <td>{!! DNS2D::getBarcodeHTML("$product->product_pdf", 'QRCODE') !!} p - {{ $product->product_pdf }}</td>
                                <td>{{ $product->created_at }}</td>
                                <td>
                                    <a href="{{ route('admin.generate_pdf', $product->uuid) }}" class="btn btn-sm btn-primary"><i class="fas fa-file-export"></i></a>
                                    <a href="{{ route('admin.product_pdf', ['uuid' => $product->uuid]) }}" class="btn btn-sm btn-secondary">Download PDF</a>
                                </td>
                                <td><a href="{{ route('admin.product.edit', $product->uuid) }}" class="btn btn-sm btn-primary"><i class="far fa-edit"></i></a></td>
                                <td>
                                    <button type="submit" class="btn btn-sm btn-danger"
                                        form="delete-{{ $product->id }}"
                                        onclick="return confirm('Are sure want to delete?')"><i class="fas fa-trash-alt"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center bg-danger">Product not created</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-dark btn-sm">{{ __('admin.print_labels') }}</button>
                {{ $data->links() }}
            </div>
        </form>
        @foreach ($data as $product)
            <form id="delete-{{ $product->id }}" action="{{ route('admin.product.destroy', $product->uuid) }}" method="POST" class="d-none">
                @method('DELETE') @csrf
            </form>
        @endforeach
    </div>
</x-admin>
