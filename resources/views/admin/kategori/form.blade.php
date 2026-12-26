@extends('layouts.admin')

@php($editing = $kategori->exists)

@section('title', $editing ? 'Ubah kategori' : 'Tambah kategori')

@section('content')
<header class="admin-head">
    <div>
        <a href="{{ route('admin.kategori.index') }}" class="admin-back">← Kembali ke daftar kategori</a>
        <h1>{{ $editing ? 'Ubah kategori' : 'Tambah kategori' }}</h1>
        @if ($editing)<p>Dipakai oleh {{ $kategori->faqs_count }} FAQ.</p>@endif
    </div>
</header>

<form method="POST" action="{{ $editing ? route('admin.kategori.update', $kategori) : route('admin.kategori.store') }}" class="admin-form" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="field">
        <label for="nama">Nama kategori</label>
        <div class="field__box @error('nama') is-invalid @enderror">
            <input id="nama" name="nama" type="text" maxlength="60" required value="{{ old('nama', $kategori->nama) }}" placeholder="Contoh: Bermain">
        </div>
        @error('nama')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="deskripsi">Deskripsi <small>(opsional)</small></label>
        <div class="field__box @error('deskripsi') is-invalid @enderror">
            <input id="deskripsi" name="deskripsi" type="text" maxlength="200" value="{{ old('deskripsi', $kategori->deskripsi) }}" placeholder="Contoh: Aturan dan jumlah pemain">
        </div>
        @error('deskripsi')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field admin-form__narrow">
        <label for="urutan">Urutan</label>
        <div class="field__box @error('urutan') is-invalid @enderror">
            <input id="urutan" name="urutan" type="number" min="0" step="1" required value="{{ old('urutan', $kategori->urutan) }}">
        </div>
        @error('urutan')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="admin-form__actions">
        <button type="submit" class="btn" data-submit>{{ $editing ? 'Simpan perubahan' : 'Tambah kategori' }}</button>
        <a href="{{ route('admin.kategori.index') }}" class="btn btn--cream">Batal</a>
    </div>
</form>
@endsection
