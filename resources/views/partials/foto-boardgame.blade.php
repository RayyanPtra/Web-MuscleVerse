{{-- Foto boardgame dari public/images/boardgame/ (dibaca otomatis oleh App\Support\BoardgamePhotos).
     Dipakai di Beranda (Isi Kotak) dan Guidebook (Komponen). Variabel opsional: $class untuk figure utama. --}}
@php($photos = \App\Support\BoardgamePhotos::all())

@if ($photos['main'])
    <figure class="photo-main {{ $class ?? '' }}">
        <a href="{{ $photos['main']['url'] }}" data-lightbox data-caption="Isi kotak Muscle Verse">
            <img src="{{ $photos['main']['url'] }}" alt="Isi kotak boardgame Muscle Verse" width="{{ $photos['main']['width'] }}" height="{{ $photos['main']['height'] }}" loading="lazy">
        </a>
        <figcaption>Isi kotak Muscle Verse</figcaption>
    </figure>
@endif

@if ($photos['gallery'])
    <div class="photo-grid">
        @foreach ($photos['gallery'] as $photo)
            <figure>
                {{-- Diklik = tampil besar (lightbox di public/js/main.js); tanpa JavaScript membuka gambarnya langsung --}}
                <a href="{{ $photo['url'] }}" data-lightbox data-caption="{{ $photo['caption'] }}">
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
