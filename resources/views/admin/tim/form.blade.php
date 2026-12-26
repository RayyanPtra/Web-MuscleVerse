@extends('layouts.admin')

@php($editing = $member->exists)

@section('title', $editing ? 'Ubah anggota' : 'Tambah anggota')

@section('content')
<header class="admin-head">
    <div>
        <a href="{{ route('admin.tim.index') }}" class="admin-back">← Kembali ke daftar tim</a>
        <h1>{{ $editing ? 'Ubah data '.$member->nama : 'Tambah anggota tim' }}</h1>
    </div>
</header>

<form method="POST" action="{{ $editing ? route('admin.tim.update', $member) : route('admin.tim.store') }}" class="admin-form" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    @foreach ([
        'nama'  => ['Nama lengkap', 'text', 100, 'Contoh: Rani Putri', true],
        'peran' => ['Peran', 'text', 100, 'Contoh: Desainer kartu & ilustrasi', true],
        'nim'   => ['NIM (opsional)', 'text', 30, 'Contoh: 1301220000', false],
    ] as $name => [$label, $type, $max, $placeholder, $required])
        <div class="field">
            <label for="{{ $name }}">{{ $label }}</label>
            <div class="field__box @error($name) is-invalid @enderror">
                <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" maxlength="{{ $max }}" placeholder="{{ $placeholder }}"
                       value="{{ old($name, $member->$name) }}" @if ($required) required @endif>
            </div>
            @error($name)<p class="field__error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div class="field admin-form__narrow">
        <label for="urutan">Urutan</label>
        <div class="field__box @error('urutan') is-invalid @enderror">
            <input id="urutan" name="urutan" type="number" min="0" step="1" required value="{{ old('urutan', $member->urutan) }}">
        </div>
        @error('urutan')
            <p class="field__error">{{ $message }}</p>
        @else
            <p class="field__hint">Angka kecil tampil lebih dulu.</p>
        @enderror
    </div>

    <div class="admin-form__actions">
        <button type="submit" class="btn" data-submit>{{ $editing ? 'Simpan perubahan' : 'Tambah anggota' }}</button>
        <a href="{{ route('admin.tim.index') }}" class="btn btn--cream">Batal</a>
    </div>
</form>
@endsection
