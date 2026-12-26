@php($home = route('home'))
<footer class="footer">
    <div class="container footer__inner">
        <div>
            <a href="{{ $home }}" class="nav__logo">
                <span class="logo-muscle">MUSCLE</span><span class="logo-verse">VERSE</span>
            </a>
            <p class="footer__tag">Boardgame edukasi fisiologi otot dengan AR.</p>
        </div>
        <nav class="footer__links" aria-label="Tautan footer">
            <a href="{{ $home }}#tentang">Tentang</a>
            <a href="{{ $home }}#cara-bermain">Cara Bermain</a>
            <a href="{{ $home }}#aplikasi">Aplikasi AR</a>
            <a href="{{ $home }}#tim">Tim</a>
            <a href="{{ route('guidebook') }}">Guidebook</a>
        </nav>
    </div>
    <div class="container footer__bottom">
        © {{ date('Y') }} Tim Muscle Verse · Muscle Foundation
    </div>
</footer>
