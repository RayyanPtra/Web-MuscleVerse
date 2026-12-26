<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel Admin') — Muscle Verse</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="page-admin">
    @auth
        <header class="admin-bar">
            <a href="{{ route('admin.dashboard') }}" class="admin-bar__logo">
                <span class="logo-muscle">MUSCLE</span> <span class="logo-verse">VERSE</span>
                <small>Admin</small>
            </a>
            <nav class="admin-bar__nav" aria-label="Menu admin">
                <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])>Dasbor</a>
                <a href="{{ route('admin.faq.index') }}" @class(['is-active' => request()->routeIs('admin.faq.*')])>FAQ</a>
                <a href="{{ route('admin.kategori.index') }}" @class(['is-active' => request()->routeIs('admin.kategori.*')])>Kategori</a>
                <a href="{{ route('admin.tim.index') }}" @class(['is-active' => request()->routeIs('admin.tim.*')])>Tim</a>
                <a href="{{ route('admin.kartu.index') }}" @class(['is-active' => request()->routeIs('admin.kartu.*')])>Kartu</a>
                <a href="{{ route('admin.pemain.index') }}" @class(['is-active' => request()->routeIs('admin.pemain.*')])>Pemain</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener">Lihat website ↗</a>
            </nav>
            <form method="POST" action="{{ route('admin.logout') }}" class="admin-bar__out">
                @csrf
                <span>{{ auth()->user()->name }}</span>
                <button type="submit" class="btn btn--danger btn--sm"><x-icon name="logout" :size="18" /> Keluar</button>
            </form>
        </header>
    @endauth

    <main class="admin-main" id="konten">
        @if (session('status'))
            <p class="auth__alert auth__alert--ok admin-flash" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>

    <script src="{{ asset('js/main.js') }}"></script>
</body>
</html>
