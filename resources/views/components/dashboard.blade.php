<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info"><div class="inner">
            <h3>{{ $user }}</h3><p>{{ __('admin.total_users') }}</p></div>
            <div class="icon"><i class="fa fa-users"></i></div>
            <a href="{{ route('admin.user.index') }}" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary"><div class="inner">
            <h3>{{ $product }}</h3><p>{{ __('admin.total_products') }}</p></div>
            <div class="icon"><i class="fas fa-th"></i></div>
            <a href="{{ route('admin.product.index') }}" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success"><div class="inner">
            <h3>{{ $category }}</h3><p>{{ __('admin.total_categories') }}</p></div>
            <div class="icon"><i class="fas fa-list-alt"></i></div>
            <a href="{{ route('admin.category.index') }}" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-secondary"><div class="inner">
            <h3>{{ $collection }}</h3><p>{{ __('admin.total_collections') }}</p></div>
            <div class="icon"><i class="fas fa-layer-group"></i></div>
            <a href="{{ route('admin.collection.index') }}" class="small-box-footer">View <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('admin.products_per_category') }}</h3></div>
            <div class="card-body">
                @php $max = max(1, $perCategory->max('products_count') ?? 1); @endphp
                @forelse ($perCategory as $cat)
                    <div class="mb-2">
                        <span>{{ $cat->name }} ({{ $cat->products_count }})</span>
                        <div style="background:#e9ecef;height:16px;">
                            <div style="background:#007bff;height:16px;width:{{ round($cat->products_count / $max * 100) }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">No categories yet</p>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('admin.total_value') }}</h3></div>
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead><tr><th>{{ __('admin.currency') }}</th><th>{{ __('admin.products') }}</th><th>{{ __('admin.total_value') }}</th></tr></thead>
                    <tbody>
                        @forelse ($totalsByCurrency as $row)
                            <tr><td>{{ $row->currency }}</td><td>{{ $row->cnt }}</td><td>{{ number_format($row->total, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center">No products yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('admin.recent_products') }}</h3></div>
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead><tr><th>{{ __('admin.name') }}</th><th>{{ __('admin.category') }}</th><th>{{ __('admin.price') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentProducts as $recent)
                            <tr>
                                <td>{{ $recent->name }}</td>
                                <td>{{ $recent->category ? $recent->category->name : '-' }}</td>
                                <td>{{ number_format($recent->price, 2) }} {{ $recent->currency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center">No products yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
