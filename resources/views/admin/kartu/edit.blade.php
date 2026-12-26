@extends('layouts.admin')

@php
    $id = $card['id'] ?? 0;
    $kode = $card['kode'] ?? '';
    $isMateri = ($card['tipe'] ?? '') === 'materi';
    $wasActive = ! empty($card['aktif']);
    $updated = ! empty($card['diperbarui'])
        ? \Illuminate\Support\Carbon::parse($card['diperbarui'])->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y, H:i')
        : null;
@endphp

@section('title', 'Ubah '.$kode)

@section('content')
<header class="admin-head">
    <div>
        <a href="{{ route('admin.kartu.index') }}" class="admin-back">← Kembali ke daftar kartu</a>
        <h1>{{ $kode }}</h1>
        <p>
            {{ $types[$card['tipe'] ?? ''] ?? ucfirst($card['tipe'] ?? '-') }}
            · {{ isset($card['level']) ? 'Level '.$card['level'] : 'Semua level' }}
            @if (! empty($card['model_3d'])) · model 3D {{ $card['model_3d'] }}@if (! empty($card['fokus_3d'])) ({{ $card['fokus_3d'] }})@endif @endif
            @if ($updated) · terakhir diubah {{ $updated }} @endif
        </p>
    </div>
</header>

@error('api')<p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>@enderror

<form method="POST" action="{{ route('admin.kartu.update', $id) }}" class="admin-form admin-form--wide" novalidate
      data-confirm-deactivate="Nonaktifkan kartu {{ $kode }}?&#10;&#10;Kartu ini tidak akan bisa dipindai di aplikasi sampai diaktifkan lagi.">
    @csrf
    @method('PUT')

    <div class="field">
        <label for="judul">Judul</label>
        <div class="field__box @error('judul') is-invalid @enderror">
            <input id="judul" name="judul" type="text" maxlength="150" required value="{{ old('judul', $card['judul'] ?? '') }}">
        </div>
        @error('judul')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="isi-kartu">Isi kartu</label>
        <div class="field__box field__box--area @error('konten') is-invalid @enderror">
            <textarea id="isi-kartu" name="konten" rows="{{ $isMateri ? 18 : 6 }}" maxlength="{{ \App\Http\Controllers\Admin\CardController::MAX_CONTENT }}" spellcheck="true"
                      @if ($isMateri) data-pages @endif>{{ old('konten', $card['konten'] ?? '') }}</textarea>
        </div>
        @error('konten')
            <p class="field__error">{{ $message }}</p>
        @else
            @if ($isMateri)
                <p class="field__hint">
                    Kartu materi terdiri dari beberapa halaman. Pisahkan tiap halaman dengan <b>satu baris kosong</b>,
                    dan awali dengan <b>Judul halaman:</b> lalu isinya. <span data-page-count></span>
                </p>
            @elseif (($card['tipe'] ?? '') === 'tantangan')
                <p class="field__hint">Kartu tantangan biasanya tanpa isi teks; soal dan pilihan jawabannya diatur terpisah di server.</p>
            @endif
        @enderror
        <p class="field__hint">Maksimal {{ number_format(\App\Http\Controllers\Admin\CardController::MAX_CONTENT, 0, ',', '.') }} karakter. <span data-char-count></span></p>

        @if ($isMateri)
            <div class="page-preview" data-page-preview hidden>
                <b class="page-preview__title">Pratinjau per halaman</b>
                <ol class="admin-pages__list" data-page-preview-list></ol>
            </div>
        @endif
    </div>

    <label class="check">
        <input type="checkbox" name="aktif" value="1" data-active-toggle data-was-active="{{ $wasActive ? '1' : '0' }}"
               @checked(session()->hasOldInput() ? old('aktif') : $wasActive)>
        Kartu aktif (bisa dipindai di aplikasi)
    </label>

    <div class="admin-form__actions">
        <button type="submit" class="btn" data-submit>Simpan</button>
        <a href="{{ route('admin.kartu.index') }}" class="btn btn--cream">Batal</a>
    </div>
</form>

{{-- ===== Hapus isi ===== --}}
@if ($isMateri && $pages)
    <section class="admin-form admin-form--wide admin-form--danger admin-pages">
        <h2 class="admin-form__title">Halaman materi ({{ count($pages) }})</h2>
        <p class="admin-form__desc">Hapus satu halaman dari kartu ini. Perubahan langsung tersimpan ke server, jadi simpan dulu suntingan di atas bila ada. Minimal 1 halaman harus tersisa.</p>
        <ol class="admin-pages__list">
            @foreach ($pages as $i => $page)
                <li>
                    <div>
                        <b>{{ $page['title'] }}</b>
                        <p>{{ \Illuminate\Support\Str::limit($page['body'], 140) }}</p>
                    </div>
                    @if (count($pages) > 1)
                        <form method="POST" action="{{ route('admin.kartu.halaman.destroy', [$id, $i + 1]) }}"
                              data-confirm="Hapus halaman &quot;{{ $page['title'] }}&quot; dari {{ $kode }}?&#10;&#10;Halaman ini langsung hilang dari kartu di aplikasi dan tidak bisa dikembalikan otomatis.">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="judul_halaman" value="{{ $page['title'] }}">
                            <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@elseif (! $isMateri && filled($card['konten'] ?? null))
    <form method="POST" action="{{ route('admin.kartu.isi.destroy', $id) }}" class="admin-form admin-form--wide admin-form--danger"
          data-confirm="Kosongkan isi {{ $kode }}?&#10;&#10;Teks kartu ini langsung hilang di aplikasi dan tidak bisa dikembalikan otomatis.">
        @csrf
        @method('DELETE')
        <h2 class="admin-form__title">Hapus isi kartu</h2>
        <p class="admin-form__desc">Mengosongkan teks isi kartu ini. Kartunya sendiri tetap ada dan tetap bisa dipindai.</p>
        <div class="admin-form__actions">
            <button type="submit" class="btn btn--danger">Kosongkan isi {{ $kode }}</button>
        </div>
    </form>
@endif
@endsection
