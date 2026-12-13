<nav class="mt-2">
    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        @role('admin|editor')
        <li class="nav-item">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ Route::is('admin.dashboard') ? 'active' : '' }}">
                <i class="nav-icon fas fa-tachometer-alt"></i>
                <p>{{ __('admin.dashboard') }}</p>
            </a>
        </li>
        @endrole
        @can('user-access')
            <li class="nav-item">
                <a href="{{ route('admin.user.index') }}"
                    class="nav-link {{ Route::is('admin.user.index') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user"></i>
                    <p>{{ __('admin.users') }}
                        <span class="badge badge-info right">{{ $userCount }}</span>
                    </p>
                </a>
            </li>
        @endcan
        @can('role-access')
            <li class="nav-item">
                <a href="{{ route('admin.role.index') }}"
                    class="nav-link {{ Route::is('admin.role.index') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-user-tag"></i>
                    <p>{{ __('admin.role') }}
                        <span class="badge badge-success right">{{ $RoleCount }}</span>
                    </p>
                </a>
            </li>
        @endcan
        @can('permission-access')
            <li class="nav-item">
                <a href="{{ route('admin.permission.index') }}"
                    class="nav-link {{ Route::is('admin.permission.index') ? 'active' : '' }}">
                    <i class="nav-icon fas fa-hat-cowboy"></i>
                    <p>{{ __('admin.permission') }}
                        <span class="badge badge-danger right">{{ $PermissionCount }}</span>
                    </p>
                </a>
            </li>
        @endcan
        @role('admin|editor')
        <li class="nav-item">
            <a href="{{ route('admin.product.index') }}"
                class="nav-link {{ Route::is('admin.product.index') ? 'active' : '' }}">
                <i class="nav-icon fas fa-th"></i>
                <p>{{ __('admin.products') }}
                    <span class="badge badge-warning right">{{ $ProductCount }}</span>
                </p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.category.index') }}" class="nav-link {{ Route::is('admin.category.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-list-alt"></i>
                <p>{{ __('admin.categories') }} <span class="badge badge-success right">{{ $CategoryCount ?? 0 }}</span></p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.subcategory.index') }}" class="nav-link {{ Route::is('admin.subcategory.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-list"></i>
                <p>{{ __('admin.sub_categories') }} <span class="badge badge-info right">{{ $SubCategoryCount ?? 0 }}</span></p>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.collection.index') }}" class="nav-link {{ Route::is('admin.collection.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-layer-group"></i>
                <p>{{ __('admin.collections') }} <span class="badge badge-secondary right">{{ $CollectionCount ?? 0 }}</span></p>
            </a>
        </li>
        @endrole
        @role('admin')
        <li class="nav-item">
            <a href="{{ route('admin.activity.index') }}" class="nav-link {{ Route::is('admin.activity.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-history"></i>
                <p>{{ __('admin.activity_log') }}</p>
            </a>
        </li>
        @endrole
        <li class="nav-item">
            <a href="{{ route('admin.profile.edit') }}"
                class="nav-link {{ Route::is('admin.profile.edit') ? 'active' : '' }}">
                <i class="nav-icon fas fa-id-card"></i>
                <p>{{ __('admin.profile') }}</p>
            </a>
        </li>
    </ul>
</nav>
