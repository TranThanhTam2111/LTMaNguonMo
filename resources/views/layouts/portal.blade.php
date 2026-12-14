<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tổng quan') · {{ $portalName }}</title>
    @if ($usesBootstrap)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @endif
    <link rel="stylesheet" href="{{ asset('css/portal-shell.css') }}">
    @unless ($usesBootstrap)
        <link rel="stylesheet" href="{{ asset('css/student-portal.css') }}">
    @endunless
    @stack('styles')
</head>
<body class="{{ $usesBootstrap ? 'portal-bootstrap' : 'portal-student' }}">
    <header class="portal-topbar">
        <a class="portal-brand" href="{{ $portalHome }}">HUIT <span>{{ $portalName }}</span></a>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button class="portal-logout" type="submit">Đăng xuất</button>
        </form>
    </header>

    <div class="portal-shell">
        <nav @class(['portal-navigation', $navigationClass ?? null]) aria-label="{{ $portalName }}">
            @yield('portal-navigation')
        </nav>

        <main id="main">
            <h1 class="portal-title">@yield('title', 'Tổng quan')</h1>
            @yield('portal-feedback')
            @yield('content')
        </main>
    </div>

    @if ($usesBootstrap)
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @endif
    @stack('scripts')
</body>
</html>
