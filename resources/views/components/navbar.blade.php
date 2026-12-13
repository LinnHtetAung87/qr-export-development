<nav class="main-header navbar navbar-expand navbar-{{ Auth::user()->mode }} navbar-light">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
    </ul>
    <ul class="navbar-nav ml-auto">
        <li class="nav-item">
            <a class="nav-link {{ app()->getLocale() === 'en' ? 'font-weight-bold' : '' }}" href="{{ route('admin.locale', 'en') }}">EN</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ app()->getLocale() === 'my' ? 'font-weight-bold' : '' }}" href="{{ route('admin.locale', 'my') }}">မြန်မာ</a>
        </li>
        <li class="nav-item">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <input type="submit" name="submit" value="{{ __('admin.logout') }}" class="btn btn-primary btn-sm">
            </form>
        </li>
    </ul>
</nav>
