@extends('layouts.admin')

@section('title', 'Masuk Admin')

@section('content')
<section class="auth">
    <div class="auth__inner">
        <a href="{{ route('home') }}" class="auth__logo" aria-label="Muscle Verse — Beranda">
            <span class="logo-muscle">MUSCLE</span>
            <span class="logo-verse">VERSE</span>
        </a>

        <div class="auth__panel">
            <h1 class="admin-login__title">Panel Admin</h1>

            <form method="POST" action="{{ route('admin.login.submit') }}" class="auth__form" novalidate>
                @csrf

                <div class="field">
                    <label for="email">Email admin</label>
                    <div class="field__box @error('email') is-invalid @enderror">
                        <x-icon name="user" :size="24" />
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255"
                               autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus
                               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    </div>
                    @error('email')<p class="field__error" id="email-error">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="field__box @error('password') is-invalid @enderror">
                        <x-icon name="lock" :size="24" />
                        <input id="password" name="password" type="password" maxlength="255" autocomplete="current-password" required
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="field__eye" data-toggle-password="password" aria-label="Tampilkan password" aria-pressed="false">
                            <x-icon name="eye" :size="22" />
                        </button>
                    </div>
                    @error('password')<p class="field__error" id="password-error">{{ $message }}</p>@enderror
                </div>

                <label class="check"><input type="checkbox" name="ingat" value="1"> Ingat saya di perangkat ini</label>

                <button type="submit" class="btn auth__submit" data-submit>Masuk</button>
            </form>

            <p class="auth__note">Halaman ini khusus tim pengelola website. Pemain masuk lewat <a href="{{ route('login') }}">halaman pemain</a>.</p>
        </div>
    </div>
</section>
@endsection
