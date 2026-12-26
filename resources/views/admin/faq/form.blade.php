@extends('layouts.admin')

@php($editing = $faq->exists)

@section('title', $editing ? 'Ubah FAQ' : 'Tambah FAQ')

@section('content')
<header class="admin-head">
    <div>
        <a href="{{ route('admin.faq.index') }}" class="admin-back">← Kembali ke daftar FAQ</a>
        <h1>{{ $editing ? 'Ubah pertanyaan' : 'Tambah pertanyaan' }}</h1>
    </div>
</header>

<form method="POST" action="{{ $editing ? route('admin.faq.update', $faq) : route('admin.faq.store') }}" class="admin-form" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="field">
        <label for="kategori_faq_id">Kategori</label>
        <div class="admin-filter">
            <select id="kategori_faq_id" name="kategori_faq_id" class="admin-select @error('kategori_faq_id') is-invalid @enderror">
                <option value="">Tanpa kategori</option>
                @foreach ($kategoriList as $kategori)
                    <option value="{{ $kategori->id }}" @selected((string) old('kategori_faq_id', $faq->kategori_faq_id) === (string) $kategori->id)>{{ $kategori->nama }}</option>
                @endforeach
            </select>
        </div>
        @error('kategori_faq_id')
            <p class="field__error">{{ $message }}</p>
        @else
            <p class="field__hint">Kategori baru bisa dibuat di menu <a href="{{ route('admin.kategori.index') }}">Kategori</a>.</p>
        @enderror
    </div>

    <div class="field">
        <label for="pertanyaan">Pertanyaan</label>
        <div class="field__box @error('pertanyaan') is-invalid @enderror">
            <input id="pertanyaan" name="pertanyaan" type="text" maxlength="200" required
                   value="{{ old('pertanyaan', $faq->pertanyaan) }}" placeholder="Contoh: Berapa lama satu permainan?">
        </div>
        @error('pertanyaan')<p class="field__error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="jawaban">Jawaban</label>
        <div class="field__box field__box--area @error('jawaban') is-invalid @enderror">
            <textarea id="jawaban" name="jawaban" rows="5" maxlength="2000" placeholder="Kosongkan bila jawaban belum siap.">{{ old('jawaban', $faq->jawaban) }}</textarea>
        </div>
        @error('jawaban')
            <p class="field__error">{{ $message }}</p>
        @else
            <p class="field__hint">Kosongkan bila belum ada jawaban. Di beranda akan tertulis "Menyusul."</p>
        @enderror
    </div>

    <div class="admin-form__row">
        <div class="field">
            <label for="urutan">Urutan</label>
            <div class="field__box @error('urutan') is-invalid @enderror">
                <input id="urutan" name="urutan" type="number" min="0" step="1" required value="{{ old('urutan', $faq->urutan) }}">
            </div>
            @error('urutan')
                <p class="field__error">{{ $message }}</p>
            @else
                <p class="field__hint">Angka kecil tampil lebih dulu.</p>
            @enderror
        </div>

        <label class="check admin-form__check">
            <input type="checkbox" name="tampil" value="1" @checked(old('tampil', $faq->tampil))>
            Tampilkan di beranda
        </label>
    </div>

    <div class="admin-form__actions">
        <button type="submit" class="btn" data-submit>{{ $editing ? 'Simpan perubahan' : 'Tambah pertanyaan' }}</button>
        <a href="{{ route('admin.faq.index') }}" class="btn btn--cream">Batal</a>
    </div>
</form>
@endsection
