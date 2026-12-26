@php($home = route('home'))
<header class="nav">
    <div class="container nav__inner">
        <a href="{{ $home }}" class="nav__logo" aria-label="Muscle Verse — Beranda">
            <span class="logo-muscle">MUSCLE</span><span class="logo-verse">VERSE</span>
        </a>

        <button class="nav__toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="nav-menu">
            <span></span><span></span><span></span>
        </button>

        <nav class="nav__menu" id="nav-menu">
            <a href="{{ $home }}#tentang">Tentang</a>
            <a href="{{ $home }}#cara-bermain">Cara Bermain</a>
            <a href="{{ $home }}#kartu">Kartu</a>
            <a href="{{ $home }}#level">Level</a>
            <a href="{{ $home }}#aplikasi">Aplikasi AR</a>
            <a href="{{ $home }}#faq">FAQ</a>
            <a href="{{ route('leaderboard') }}" @if (request()->routeIs('leaderboard')) aria-current="page" @endif>Leaderboard</a>
            <a href="{{ route('guidebook') }}" class="btn btn--sm {{ request()->routeIs('guidebook') ? 'btn--cream' : '' }}">Guidebook</a>
            @if ($player = session('player'))
                <a href="{{ route('akun') }}" class="nav__player" title="Akun saya">
                    <x-avatar :name="$player['display_name'] ?? '?'" :size="32" class="nav__avatar" />
                    <span>{{ $player['display_name'] }}</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="btn btn--sm btn--cream">Masuk</a>
            @endif
        </nav>
    </div>
</header>
