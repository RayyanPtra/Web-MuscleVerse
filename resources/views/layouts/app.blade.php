<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Muscle Verse — Boardgame Edukasi Fisiologi Otot')</title>
    <meta name="description" content="@yield('description', 'Muscle Verse: boardgame edukasi fisiologi otot dengan Augmented Reality. Kumpulkan ATP, Ca²⁺, dan Glukosa sambil belajar struktur, kontraksi, dan energi otot.')">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @stack('head')
</head>
<body class="@yield('body_class')">
    @include('partials.nav')

    @if (session('status') && ! request()->routeIs('login', 'register', 'akun'))
        <div class="toast" role="status" data-toast>{{ session('status') }}</div>
    @endif

    <main id="konten">
        @yield('content')
    </main>

    @include('partials.footer')

    <script src="{{ asset('js/main.js') }}"></script>
    @stack('scripts')
</body>
</html>
