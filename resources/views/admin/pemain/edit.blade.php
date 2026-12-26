@extends('layouts.admin')

@php
    $id = $player['id'] ?? 0;
    $username = $player['username'] ?? '';
    $date = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y, H:i') : '—';
@endphp

@section('title', 'Kelola '.$username)

@section('content')
<header class="admin-head">
    <div>
        <a href="{{ route('admin.pemain.index') }}" class="admin-back">← Kembali ke daftar pemain</a>
        <h1>{{ $player['display_name'] ?? $username }}</h1>
        <p>{{ '@'.$username }} · ID {{ $id }} · terdaftar {{ $date($player['dibuat'] ?? null) }}</p>
    </div>
</header>

@error('api')<p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>@enderror

<div class="admin-stack">
    {{-- Ubah data --}}
    <form method="POST" action="{{ route('admin.pemain.update', $id) }}" class="admin-form" novalidate>
        @csrf
        @method('PUT')
        <h2 class="admin-form__title">Data akun</h2>
        @error('api', 'data')<p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>@enderror

        <div class="field">
            <label for="display_name">Nama tampilan</label>
            <div class="field__box @error('display_name', 'data') is-invalid @enderror">
                <input id="display_name" name="display_name" type="text" maxlength="50" required value="{{ old('display_name', $player['display_name'] ?? '') }}">
            </div>
            @error('display_name', 'data')<p class="field__error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="username">Username</label>
            <div class="field__box @error('username', 'data') is-invalid @enderror">
                <input id="username" name="username" type="text" minlength="3" maxlength="30" required autocapitalize="none" spellcheck="false"
                       value="{{ old('username', $username) }}">
            </div>
            @error('username', 'data')
                <p class="field__error">{{ $message }}</p>
            @else
                <p class="field__hint">3–30 karakter: huruf, angka, - dan _. Pemain memakai username ini untuk masuk.</p>
            @enderror
        </div>

        <div class="admin-form__actions">
            <button type="submit" class="btn" data-submit>Simpan perubahan</button>
        </div>
    </form>

    {{-- Reset password --}}
    <form method="POST" action="{{ route('admin.pemain.password', $id) }}" class="admin-form" novalidate>
        @csrf
        @method('PUT')
        <h2 class="admin-form__title">Reset password</h2>
        <p class="admin-form__desc">Gunakan bila pemain lupa password. Pemain akan keluar dari semua perangkat dan harus masuk dengan password baru.</p>
        @error('api', 'password')<p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>@enderror

        <div class="field">
            <label for="password">Password baru</label>
            <div class="field__box @error('password', 'password') is-invalid @enderror">
                <input id="password" name="password" type="password" minlength="6" maxlength="100" autocomplete="new-password" required>
                <button type="button" class="field__eye" data-toggle-password="password" aria-label="Tampilkan password" aria-pressed="false">
                    <x-icon name="eye" :size="22" />
                </button>
            </div>
            @error('password', 'password')
                <p class="field__error">{{ $message }}</p>
            @else
                <p class="field__hint">Minimal 6 karakter. Beri tahu pemain secara langsung, jangan lewat grup.</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Ulangi password baru</label>
            <div class="field__box">
                <input id="password_confirmation" name="password_confirmation" type="password" maxlength="100" autocomplete="new-password" required>
            </div>
        </div>

        <div class="admin-form__actions">
            <button type="submit" class="btn" data-submit>Reset password</button>
        </div>
    </form>

    {{-- Hapus akun --}}
    <form method="POST" action="{{ route('admin.pemain.destroy', $id) }}" class="admin-form admin-form--danger"
          data-confirm="Hapus akun {{ '@'.$username }}?&#10;&#10;Progres, buff, keanggotaan room, dan battle pemain ini ikut terhapus. Room yang dia buat (sebagai host) juga hilang untuk semua anggotanya.&#10;&#10;Tindakan ini TIDAK bisa dibatalkan.">
        @csrf
        @method('DELETE')
        <h2 class="admin-form__title">Hapus akun</h2>
        <p class="admin-form__desc">Menghapus akun beserta <b>semua progres, buff, keanggotaan room, dan battle</b> pemain ini. Bila pemain ini host sebuah room, room itu ikut terhapus untuk semua anggotanya. Tidak bisa dibatalkan.</p>
        <div class="admin-form__actions">
            <button type="submit" class="btn btn--danger">Hapus akun {{ '@'.$username }}</button>
        </div>
    </form>
</div>
@endsection
