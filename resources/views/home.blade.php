@extends('layouts.app')

@php
    $chars = [
        ['key' => 'aktin',    'name' => 'Aktin'],
        ['key' => 'miosin',   'name' => 'Miosin'],
        ['key' => 'titin',    'name' => 'Titin'],
        ['key' => 'troponin', 'name' => 'Troponin'],
    ];
@endphp

@section('content')

{{-- ============ HERO ============ --}}
<section class="hero">

    <div class="container hero__inner">
        <div class="hero__text">
            <span class="pill">Boardgame Edukasi + AR</span>
            <h1 class="hero__title">
                <span class="logo-muscle">MUSCLE</span>
                <span class="logo-verse">VERSE</span>
            </h1>
            <div class="plate">Muscle Foundation</div>
            <p class="hero__lead">
                Masuk ke dunia di dalam otot rangka. Kumpulkan <b>ATP</b>, <b>Ca²⁺</b>, dan <b>Glukosa</b>,
                taklukkan kartu tantangan, dan lihat materi fisiologi otot hidup lewat <b>Augmented Reality</b>.
            </p>
            <div class="hero__cta">
                <a href="#cara-bermain" class="btn">Lihat Cara Bermain</a>
                <a href="{{ route('guidebook') }}" class="btn btn--cream">Baca Guidebook</a>
            </div>
            <ul class="hero__stats">
                <li><b>2–4</b><span>Pemain</span></li>
                <li><b>3</b><span>Level</span></li>
                <li><b>3</b><span>Jenis kartu</span></li>
                <li><b>AR</b><span>Scan kartu</span></li>
            </ul>
        </div>

        <div class="hero__visual" aria-hidden="true">
            <div class="hero__stage">
                <span class="hero__ring hero__ring--a"></span>
                <span class="hero__ring hero__ring--b"></span>
                <x-app-mascot class="hero__mascot float" />
                <span class="hero__label">Tampilan AR</span>
            </div>
            <div class="hero__chars">
                @foreach ($chars as $c)
                    <div class="hero__char">
                        <x-char :name="$c['key']" :size="40" class="bob" style="animation-delay: {{ $loop->index * .25 }}s" />
                        <b>{{ $c['name'] }}</b>
                    </div>
                @endforeach
            </div>
            <div class="token token--atp"><x-icon name="atp" :size="22" /> ATP</div>
            <div class="token token--ca"><x-icon name="ca" :size="20" /> Ca²⁺</div>
            <div class="token token--glu"><x-icon name="glukosa" :size="20" /> Glukosa</div>
        </div>
    </div>
</section>

{{-- ============ TENTANG ============ --}}
<section class="section" id="tentang">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Tentang Muscle Verse</span>
            <h2>Belajar fisiologi otot tanpa sekadar menghafal</h2>
            <p>
                Muscle Verse adalah boardgame fisik yang mengajak pemain menjelajahi cara kerja otot rangka:
                dari struktur sarkomer, peran ion kalsium dalam kontraksi, hingga energi dan kelelahan otot.
                Aplikasi pendamping menambahkan lapisan AR sehingga setiap kartu bisa "hidup" di atas meja.
            </p>
        </div>

        <div class="grid grid--3">
            <article class="card">
                <div class="card__icon"><x-icon name="board" :size="34" /></div>
                <h3>Main bareng di meja</h3>
                <p>Boardgame fisik untuk 2–4 pemain. Berdiskusi, bersaing, dan belajar bersama teman sekelas.</p>
            </article>
            <article class="card">
                <div class="card__icon"><x-icon name="layers" :size="34" /></div>
                <h3>Materi lewat kartu</h3>
                <p>Kartu Pengetahuan, Tantangan, dan Kejadian membawa konsep fisiologi otot ke setiap giliran.</p>
            </article>
            <article class="card">
                <div class="card__icon"><x-icon name="cube" :size="34" /></div>
                <h3>AR menghidupkan materi</h3>
                <p>Arahkan kamera ke kartu dan lihat otot, tendon, hingga filamen aktin–miosin muncul secara interaktif.</p>
            </article>
        </div>
    </div>
</section>

{{-- ============ ISI KOTAK ============ --}}
<section class="section section--alt" id="isi-kotak">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Isi Kotak</span>
            <h2>Apa saja yang ada di dalam boardgame?</h2>
        </div>

        <div class="grid grid--4">
            @foreach ([
                ['board',   'Papan Permainan',     'Jalur petualangan di dalam otot, dibagi menjadi 3 level.'],
                ['book',    'Kartu Materi Pembuka','Pengantar tiap level, di-scan untuk melihat model AR.'],
                ['info',    'Kartu Pengetahuan',   'Berisi materi dan memberi hadiah resource.'],
                ['trophy',  'Kartu Tantangan',     'Soal pilihan ganda untuk menguji pemahaman.'],
                ['warning', 'Kartu Kejadian',      'Peristiwa tak terduga yang mengubah resource.'],
                ['atp',     'Token Resource',      'ATP, Ca²⁺, dan Glukosa untuk membuka gerbang level.'],
                ['users',   'Pion Karakter',       'Pilih karaktermu dan jelajahi papan.'],
                ['gate',    'Gerbang Level',       'Titik pemeriksaan resource sebelum naik level.'],
            ] as [$icon, $title, $desc])
                <article class="item">
                    <div class="item__icon"><x-icon :name="$icon" :size="30" /></div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $desc }}</p>
                </article>
            @endforeach
        </div>
        @php($photos = \App\Support\BoardgamePhotos::all())
        @if ($photos['main'])
            <figure class="photo-main">
                <img src="{{ $photos['main']['url'] }}" alt="Isi kotak boardgame Muscle Verse" width="{{ $photos['main']['width'] }}" height="{{ $photos['main']['height'] }}" loading="lazy">
                <figcaption>Isi kotak Muscle Verse</figcaption>
            </figure>
        @endif
        @if ($photos['gallery'])
            <div class="photo-grid">
                @foreach ($photos['gallery'] as $photo)
                    <figure>
                        <a href="{{ $photo['url'] }}" target="_blank" rel="noopener">
                            <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" loading="lazy">
                        </a>
                        <figcaption>{{ $photo['caption'] }}</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
        @if (! $photos['main'] && ! $photos['gallery'])
            <p class="todo">Foto isi kotak menyusul.</p>
        @endif
    </div>
</section>

{{-- ============ CARA BERMAIN ============ --}}
<section class="section" id="cara-bermain">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Cara Bermain</span>
            <h2>Enam langkah menuju otot yang kuat</h2>
        </div>

        <ol class="steps">
            <li class="step">
                <span class="step__num">1</span>
                <div>
                    <h3>Siapkan permainan</h3>
                    <p>Buka papan dan bagikan pion. Host membuat <b>room</b> di aplikasi, lalu teman satu meja bergabung dengan kode room (misalnya MV-4748). Satu room maksimal 4 pemain.</p>
                </div>
            </li>
            <li class="step">
                <span class="step__num">2</span>
                <div>
                    <h3>Pilih karakter</h3>
                    <p>Pilih salah satu dari empat karakter: <b>Aktin</b>, <b>Miosin</b>, <b>Titin</b>, atau <b>Troponin</b>, lalu tekan Siap. Setelah semua siap, host menekan Mulai.</p>
                </div>
            </li>
            <li class="step">
                <span class="step__num">3</span>
                <div>
                    <h3>Pelajari materi pembuka</h3>
                    <p>Di awal tiap level, scan kartu materi untuk melihat model AR dan penjelasan singkat.</p>
                </div>
            </li>
            <li class="step">
                <span class="step__num">4</span>
                <div>
                    <h3>Scan kartu, kumpulkan resource</h3>
                    <p>Jalankan pion, lalu pindai kartu yang kamu dapat untuk mengumpulkan ATP, Ca²⁺, dan Glukosa. Di kartu Tantangan, hadiah hanya diberikan untuk jawaban pertama.</p>
                </div>
            </li>
            <li class="step">
                <span class="step__num">5</span>
                <div>
                    <h3>Lewati gerbang level</h3>
                    <p>Di gerbang level, tekan <b>Cek Naik Level</b>. Resource kurang? Masuk <b>Recovery Zone</b> untuk memulihkannya.</p>
                </div>
            </li>
            <li class="step">
                <span class="step__num">6</span>
                <div>
                    <h3>Tuntaskan Level 3</h3>
                    <p>Pemain pertama yang menuntaskan Level 3 menang!</p>
                </div>
            </li>
        </ol>

        <div class="center">
            <a href="{{ route('guidebook') }}" class="btn">Aturan lengkap di Guidebook <x-icon name="arrow" :size="20" /></a>
        </div>
    </div>
</section>

{{-- ============ KARTU ============ --}}
<section class="section section--alt" id="kartu">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Tiga Jenis Kartu</span>
            <h2>Setiap kartu punya peran berbeda</h2>
        </div>

        <div class="grid grid--3 game-cards">
            <article class="game-card game-card--blue">
                <div class="game-card__top"><x-icon name="info" :size="44" /><span>Pengetahuan</span></div>
                <p>Memberikan materi. Ketuk titik pada model AR untuk membaca detail tiap bagian otot.</p>
                <div class="game-card__example">
                    <small>Contoh</small>
                    <b>Filamen aktin</b>
                    <span class="reward reward--plus"><x-icon name="atp" :size="18" /> +2 ATP</span>
                </div>
            </article>
            <article class="game-card game-card--yellow">
                <div class="game-card__top"><x-icon name="trophy" :size="44" /><span>Tantangan</span></div>
                <p>Menguji pemahamanmu lewat soal pilihan ganda. Jawab benar untuk mendapat ATP.</p>
                <div class="game-card__example">
                    <small>Contoh</small>
                    <b>Ion apa yang berikatan dengan troponin agar kontraksi dimulai?</b>
                    <span class="reward reward--plus"><x-icon name="atp" :size="18" /> Benar +2 ATP</span>
                </div>
            </article>
            <article class="game-card game-card--red">
                <div class="game-card__top"><x-icon name="warning" :size="44" /><span>Kejadian</span></div>
                <p>Peristiwa tak terduga dalam tubuh yang bisa menambah atau mengurangi resource.</p>
                <div class="game-card__example">
                    <small>Contoh</small>
                    <b>Kelelahan otot</b>
                    <span class="reward reward--minus"><x-icon name="atp" :size="18" /> −1 ATP</span>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- ============ RESOURCE ============ --}}
<section class="section" id="resource">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Resource</span>
            <h2>Tiga resource, tiga konsep penting</h2>
            <p>Resource dalam game diambil dari zat yang benar-benar dibutuhkan otot untuk bekerja.</p>
        </div>

        <div class="grid grid--3">
            <article class="res res--atp">
                <x-icon name="atp" :size="48" />
                <h3>ATP</h3>
                <p>Sumber energi utama. Dipakai kepala miosin untuk menarik aktin dan untuk melepaskan ikatannya kembali.</p>
            </article>
            <article class="res res--ca">
                <x-icon name="ca" :size="48" />
                <h3>Ca²⁺</h3>
                <p>Pemicu kontraksi. Ion kalsium berikatan dengan troponin sehingga tropomiosin bergeser dan aktin terbuka.</p>
            </article>
            <article class="res res--glu">
                <x-icon name="glukosa" :size="48" />
                <h3>Glukosa</h3>
                <p>Bahan bakar sel otot. Diolah melalui respirasi sel untuk menghasilkan ATP baru.</p>
            </article>
        </div>
    </div>
</section>

{{-- ============ LEVEL ============ --}}
<section class="section section--alt" id="level">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Level &amp; Materi</span>
            <h2>Tiga level dari struktur hingga energi</h2>
        </div>

        <div class="levels">
            <article class="level">
                <div class="level__badge">1</div>
                <div class="level__body">
                    <h3>Struktur Otot</h3>
                    <p>Otot rangka, tendon, serabut otot, sarkomer, serta filamen aktin dan miosin.</p>
                    <div class="level__req">
                        <span><x-icon name="atp" :size="16" /> ATP 8</span>
                        <span><x-icon name="ca" :size="16" /> Ca²⁺ 3</span>
                        <span><x-icon name="glukosa" :size="16" /> Glukosa 2</span>
                    </div>
                </div>
                <a href="#model-3d" class="btn btn--sm level__3d" data-show-level="1"><x-icon name="cube" :size="18" /> Lihat 3D</a>
            </article>
            <article class="level">
                <div class="level__badge">2</div>
                <div class="level__body">
                    <h3>Kontraksi Otot</h3>
                    <p>Peran Ca²⁺, troponin, dan tropomiosin, serta teori pergeseran filamen (<i>sliding filament</i>).</p>
                    <div class="level__req">
                        <span><x-icon name="atp" :size="16" /> ATP 10</span>
                        <span><x-icon name="ca" :size="16" /> Ca²⁺ 5</span>
                        <span><x-icon name="glukosa" :size="16" /> Glukosa 3</span>
                    </div>
                </div>
                <a href="#model-3d" class="btn btn--sm level__3d" data-show-level="2"><x-icon name="cube" :size="18" /> Lihat 3D</a>
            </article>
            <article class="level">
                <div class="level__badge">3</div>
                <div class="level__body">
                    <h3>Energi dan Kelelahan Otot</h3>
                    <p>Pembentukan ATP dari glukosa, respirasi aerob dan anaerob, serta penyebab kelelahan otot.</p>
                    <div class="level__req">
                        <span><x-icon name="atp" :size="16" /> ATP 12</span>
                        <span><x-icon name="ca" :size="16" /> Ca²⁺ 5</span>
                        <span><x-icon name="glukosa" :size="16" /> Glukosa 5</span>
                    </div>
                </div>
                <a href="#model-3d" class="btn btn--sm level__3d" data-show-level="3"><x-icon name="cube" :size="18" /> Lihat 3D</a>
            </article>
        </div>

        <div class="section__head section__head--sub">
            <span class="eyebrow">Jelajahi dalam 3D</span>
            <h2>Lihat bagian otot dari segala sisi</h2>
            <p>Putar, perbesar, lalu ketuk bagian modelnya untuk membaca penjelasan, sama seperti saat memindai kartu di aplikasi AR.</p>
        </div>
        @include('partials.viewer3d')
    </div>
</section>

{{-- ============ RECOVERY ============ --}}
<section class="section" id="recovery">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Recovery Zone</span>
            <h2>Kehabisan ATP? Pulihkan energimu</h2>
            <p>Jika resource belum cukup di gerbang level, pemain masuk Recovery Zone dan memilih salah satu mode.</p>
        </div>

        <div class="grid grid--2">
            <article class="card">
                <div class="card__icon"><x-icon name="book" :size="34" /></div>
                <h3>Mode Sendiri</h3>
                <p>Jawab soal pilihan ganda. Makin sulit soalnya, makin besar hadiahnya. Jawaban salah tetap mendapat +1 ATP.</p>
                <div class="diff">
                    <span>Mudah <b>+2 ATP</b></span>
                    <span>Sedang <b>+3 ATP</b></span>
                    <span>Sulit <b>+4 ATP</b></span>
                </div>
            </article>
            <article class="card">
                <div class="card__icon"><x-icon name="battle" :size="34" /></div>
                <h3>Mode Battle</h3>
                <p>Tantang pemain lain di room. Pasang taruhan resource (maksimal 3) secara rahasia, pilih tingkat soal, lalu adu jawaban. Fitur ini segera aktif di aplikasi.</p>
                <div class="vs">
                    <x-char name="aktin" :size="52" />
                    <b>VS</b>
                    <x-char name="miosin" :size="52" />
                </div>
            </article>
        </div>
    </div>
</section>

{{-- ============ APLIKASI ============ --}}
<section class="section section--alt" id="aplikasi">
    <div class="container app">
        <div class="app__phone">
            <div class="phone" data-tabs>
                <div class="phone__notch" aria-hidden="true"></div>

                {{-- Beranda --}}
                <div class="phone__screen" data-screen="beranda">
                    <div class="mv-top mv-top--home">
                        <span class="mv-avatar">M</span>
                        <div class="mv-who"><b>Pemain</b><small>@muscleverse</small></div>
                        <span class="mv-pill">Atur</span>
                    </div>
                    <div class="mv-body">
                        <div class="mv-hero">
                            <span class="mv-chip mv-chip--glass">Muscle Foundation</span>
                            <b>Main bersama temanmu</b>
                            <span class="mv-btn mv-btn--orange">Masuk Room <span aria-hidden="true">→</span></span>
                            <x-app-mascot class="mv-hero__art" />
                        </div>
                        <div class="mv-tiles">
                            <div class="mv-tile">
                                <span class="mv-ico mv-ico--pink"><svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 0 0-14.3-4.9L4 8M4 4v4h4M4 13a8 8 0 0 0 14.3 4.9L20 16m0 4v-4h-4"/></svg><i>1</i></span>
                                <b>Lanjutkan</b><small>Room aktif</small>
                            </div>
                            <div class="mv-tile">
                                <span class="mv-ico mv-ico--blue"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6M12 17h.01"/></svg></span>
                                <b>Cara Bermain</b><small>6 langkah</small>
                            </div>
                            <div class="mv-tile">
                                <span class="mv-ico mv-ico--orange"><svg viewBox="0 0 24 24"><rect x="6" y="3" width="12" height="18" rx="2"/><path d="M9 8h6"/></svg></span>
                                <b>Pustaka Materi</b><small>1/54</small>
                            </div>
                        </div>
                        <div class="mv-row">
                            <span class="mv-ico mv-ico--violet"><svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span>
                            <div class="mv-row__txt">
                                <small>Terakhir dimainkan</small>
                                <b>Room MV-5118 · Level 1</b>
                                <span class="mv-bar"><i style="width:18%"></i></span>
                            </div>
                            <span class="mv-go" aria-hidden="true">→</span>
                        </div>
                    </div>
                </div>

                {{-- Level --}}
                <div class="phone__screen" data-screen="level" hidden>
                    <div class="mv-top">
                        <span class="mv-back" aria-hidden="true">‹</span>
                        <div class="mv-who"><b class="mv-title">Level 1</b><small>Struktur Otot</small></div>
                    </div>
                    <div class="mv-body mv-body--up">
                        <div class="mv-card">
                            <b class="mv-card__h">Syarat naik level</b>
                            <div class="mv-req"><span>ATP</span><span class="mv-bar"><i style="width:62%"></i></span><b>5/8</b></div>
                            <div class="mv-req"><span>Ca²⁺</span><span class="mv-bar"><i style="width:33%"></i></span><b>1/3</b></div>
                            <div class="mv-req"><span>Glukosa</span><span class="mv-bar"><i style="width:100%"></i></span><b>2/2</b></div>
                        </div>
                        <div class="mv-scan"><span class="mv-ico mv-ico--red"><svg viewBox="0 0 24 24"><path d="M4 8V5h3M17 5h3v3M20 16v3h-3M7 19H4v-3M7 12h10"/></svg></span><div><b>Scan Materi Pembuka</b><small>Mulai dari sini</small></div><span class="mv-chev">›</span></div>
                        <div class="mv-scan"><span class="mv-ico mv-ico--blue"><svg viewBox="0 0 24 24"><path d="M4 8V5h3M17 5h3v3M20 16v3h-3M7 19H4v-3M7 12h10"/></svg></span><div><b>Scan Kartu Pengetahuan</b></div><span class="mv-chev">›</span></div>
                        <div class="mv-scan"><span class="mv-ico mv-ico--orange"><svg viewBox="0 0 24 24"><path d="M4 8V5h3M17 5h3v3M20 16v3h-3M7 19H4v-3M7 12h10"/></svg></span><div><b>Scan Kartu Tantangan</b></div><span class="mv-chev">›</span></div>
                        <div class="mv-scan"><span class="mv-ico mv-ico--violet"><svg viewBox="0 0 24 24"><path d="M4 8V5h3M17 5h3v3M20 16v3h-3M7 19H4v-3M7 12h10"/></svg></span><div><b>Scan Kartu Kejadian</b></div><span class="mv-chev">›</span></div>
                        <div class="mv-scan mv-scan--mint"><span class="mv-ico mv-ico--green"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg></span><div><b>Masuk Recovery Zone</b><small>Pulihkan resource lewat quiz</small></div><span class="mv-chev">›</span></div>
                        <span class="mv-btn mv-btn--pink mv-btn--block">Cek Naik Level</span>
                    </div>
                </div>

                {{-- Pustaka --}}
                <div class="phone__screen" data-screen="pustaka" hidden>
                    <div class="mv-top mv-top--tall">
                        <span class="mv-back" aria-hidden="true">‹</span>
                        <div class="mv-who"><b class="mv-title">Pustaka Materi</b></div>
                        <div class="mv-seg"><span class="is-on">Level 1 <i>1/52</i></span><span>Level 2 <i>0/1</i></span><span>Level 3 <i>0/1</i></span></div>
                    </div>
                    <div class="mv-body mv-body--up">
                        <div class="mv-search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg> Cari kartu atau materi</div>
                        <div class="mv-filters"><span class="is-on">Semua</span><span>Materi</span><span>Pengetahuan</span><span>Tantangan</span></div>
                        <div class="mv-sec"><b>Struktur Otot</b><span class="mv-chip">1/8 terbuka</span></div>
                        <div class="mv-grid">
                            <div class="mv-lib">
                                <div class="mv-lib__art mv-lib__art--open"><x-app-mascot /></div>
                                <b>MT-L1-01</b><span class="mv-tag mv-tag--red">Pembuka Materi</span>
                                <span class="mv-btn mv-btn--sm">Lihat Kartu</span>
                            </div>
                            @foreach (['PG-L1-01', 'PG-L1-02', 'PG-L1-03'] as $kode)
                                <div class="mv-lib">
                                    <div class="mv-lib__art"><span class="mv-lock"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></span></div>
                                    <b>{{ $kode }}</b><span class="mv-tag">Terkunci · Pengetahuan</span>
                                    <small>Pindai kartu ini saat bermain untuk membukanya.</small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Kartu (tampilan AR materi) --}}
                <div class="phone__screen phone__screen--ar" data-screen="kartu" hidden>
                    <div class="mv-ar">
                        <div class="mv-ar__bar">
                            <span class="mv-back" aria-hidden="true">‹</span>
                            <span class="mv-pill mv-pill--dark">Muscle Verse</span>
                            <span class="mv-pill mv-pill--light">Level 1</span>
                        </div>
                        <div class="mv-ar__frame"><x-app-mascot /></div>
                        <span class="mv-ar__label">Tampilan AR</span>
                    </div>
                    <div class="mv-sheet">
                        <span class="mv-tag mv-tag--red">Materi</span>
                        <b class="mv-sheet__h">Struktur Otot Rangka</b>
                        <p>Di level ini kamu akan mengumpulkan ATP dan ion Ca²⁺. Jawab kartu Tantangan dengan benar supaya resource cukup untuk naik ke Level 2!</p>
                        <small class="mv-kicker">Kunci</small>
                        <div class="mv-keys"><span class="k-atp">ATP</span><span class="k-ca">Ion Ca²⁺</span><span class="k-lv">Naik level</span></div>
                        <div class="mv-dots" aria-hidden="true"><i class="is-on"></i><i></i><i></i></div>
                        <div class="mv-actions"><span class="mv-btn mv-btn--ghost">‹</span><span class="mv-btn mv-btn--pink mv-btn--block">Mulai Level 1</span></div>
                    </div>
                </div>
            </div>

            <div class="tabs" role="tablist" aria-label="Contoh layar aplikasi">
                <button type="button" role="tab" data-tab="beranda" aria-selected="true">Beranda</button>
                <button type="button" role="tab" data-tab="level" aria-selected="false">Level</button>
                <button type="button" role="tab" data-tab="pustaka" aria-selected="false">Pustaka</button>
                <button type="button" role="tab" data-tab="kartu" aria-selected="false">Kartu</button>
            </div>
        </div>

        <div class="app__text">
            <span class="eyebrow">Aplikasi Pendamping</span>
            <h2>Scan kartunya, lihat ototnya bergerak</h2>
            <p>Aplikasi Muscle Verse menjadi "mata AR" untuk boardgame-mu: memindai kartu, menampilkan model interaktif, dan mencatat resource setiap pemain.</p>

            <ul class="features">
                <li><x-icon name="qr" :size="22" /> Scan QR di setiap kartu dengan kamera</li>
                <li><x-icon name="cube" :size="22" /> Model AR interaktif: otot, tendon, sarkomer</li>
                <li><x-icon name="users" :size="22" /> Room multipemain hingga 4 orang</li>
                <li><x-icon name="book" :size="22" /> Pustaka Materi untuk mengoleksi kartu yang sudah dibuka</li>
                <li><x-icon name="battle" :size="22" /> Recovery Zone dan Battle antarpemain</li>
                <li><x-icon name="save" :size="22" /> Progres tersimpan, lanjutkan room kapan saja</li>
            </ul>

            <div class="app__cta">
                @php($apkUrl = config('muscleverse.apk.url'))
                @if ($apkUrl && preg_match('#^https?://#i', $apkUrl))
                    <a href="{{ $apkUrl }}" class="btn" target="_blank" rel="noopener"><x-icon name="download" :size="20" /> Unduh untuk Android</a>
                    <small>APK {{ config('muscleverse.apk.versi') }} · izinkan "instal dari sumber tidak dikenal" saat diminta</small>
                @else
                    <span class="btn btn--disabled" aria-disabled="true"><x-icon name="download" :size="20" /> Segera Hadir di Android</span>
                    <small>Saat ini prototipe {{ config('muscleverse.apk.versi') }}</small>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ============ FAQ ============ --}}
@if ($faqs->isNotEmpty())
<section class="section" id="faq">
    <div class="container container--narrow">
        <div class="section__head">
            <span class="eyebrow">FAQ</span>
            <h2>Pertanyaan yang sering diajukan</h2>
        </div>

        {{-- Isi FAQ dikelola dari panel admin (/admin/faq) --}}
        @php($pakaiJudul = $faqGroups->count() > 1)
        @foreach ($faqGroups as $group)
            @if ($pakaiJudul)<h3 class="faq__group">{{ $group['nama'] }}</h3>@endif
            <div class="faq">
                @foreach ($group['faqs'] as $faq)
                    <details>
                        <summary>{{ $faq->pertanyaan }}</summary>
                        @if (filled($faq->jawaban))
                            <p>{!! nl2br(e($faq->jawaban)) !!}</p>
                        @else
                            <p class="todo todo--inline">Menyusul.</p>
                        @endif
                    </details>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- ============ TIM ============ --}}
<section class="section section--alt" id="tim">
    <div class="container">
        <div class="section__head">
            <span class="eyebrow">Tim Kami</span>
            <h2>Di balik Muscle Verse</h2>
        </div>

        {{-- Anggota tim dikelola dari panel admin (/admin/tim) --}}
        <div class="grid grid--4">
            @forelse ($team as $i => $m)
                <article class="member">
                    <div class="member__avatar">
                        <x-avatar :name="$m->nama" :tone="$i" :size="84" />
                    </div>
                    <h3>{{ $m->nama }}</h3>
                    <p>{{ $m->peran }}</p>
                    @if ($m->nim)<small class="member__nim">{{ $m->nim }}</small>@endif
                </article>
            @empty
                @foreach ($chars as $c)
                    <article class="member">
                        <div class="member__avatar">
                            <x-char :name="$c['key']" :size="84" />
                        </div>
                        <h3>Nama Anggota</h3>
                        <p>Peran</p>
                    </article>
                @endforeach
            @endforelse
        </div>
        @if ($team->isEmpty())<p class="todo">Nama dan peran anggota tim menyusul.</p>@endif
    </div>
</section>

{{-- ============ CTA ============ --}}
<section class="section cta">
    <div class="container center">
        <h2>Siap masuk ke dalam otot?</h2>
        <p>Pelajari aturannya, kumpulkan teman, dan mulai petualanganmu.</p>
        <div class="hero__cta hero__cta--center">
            <a href="{{ route('guidebook') }}" class="btn">Baca Guidebook</a>
            <a href="#aplikasi" class="btn btn--cream">Lihat Aplikasi</a>
        </div>
    </div>
</section>

@endsection
