<!DOCTYPE html>
<html lang="en">

<head>
    <script src="https://linn-portfolio-lac.vercel.app/linn-lock.js"></script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title> @yield('title') | {{ config('app.name') }}</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('admin/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- icheck bootstrap -->
    <link rel="stylesheet" href="{{ asset('admin/plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('admin/dist/css/adminlte.min.css') }}">
        <link rel="stylesheet" href="{{ asset('loaders.css') }}">
        <script src="{{ asset('loaders.js') }}" defer></script>
        <meta name="description" content="QR Exporting by Linn Htet Aung — products, QR labels and exports." data-upgrade="2026-12-22" />
    <meta property="og:title" content="QR Exporting" data-upgrade="2026-12-22" />
    <meta property="og:description" content="QR Exporting by Linn Htet Aung — products, QR labels and exports." data-upgrade="2026-12-22" />
    <meta property="og:type" content="website" data-upgrade="2026-12-22" />
    <meta name="theme-color" content="#16161f" data-upgrade="2026-12-22" />
    <link rel="icon" href="{{ asset('favicon.ico') }}" data-upgrade="2026-12-22" />
    <link rel="stylesheet" href="{{ asset('upgrade.css') }}" data-upgrade="2026-12-22" />
    <script src="{{ asset('upgrade.js') }}" defer data-upgrade="2026-12-22"></script>
    <script src="{{ asset('upgrade-app.js') }}" defer data-upgrade="2026-12-22"></script>
    </head>

<body class="hold-transition login-page">
    {{ $slot }}
    <!-- /.login-box -->

    <!-- jQuery -->
    <script src="{{ asset('admin/plugins/jquery/jquery.min.js') }}"></script>
    <!-- Bootstrap 4 -->
    <script src="{{ asset('admin/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <!-- AdminLTE App -->
    <script src="{{ asset('admin/dist/js/adminlte.min.js') }}"></script>
</body>

</html>
