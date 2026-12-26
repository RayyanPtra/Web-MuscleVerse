@extends('layouts.app')

@php($isLogin = $mode === 'login')

@section('title', ($isLogin ? 'Masuk' : 'Daftar') . ' — Muscle Verse')
@section('description', 'Masuk atau buat akun pemain Muscle Verse.')
@section('body_class', 'page-auth')

@section('content')
<section class="auth">
    <div class="auth__inner">
        <a href="{{ route('home') }}" class="auth__logo" aria-label="Muscle Verse — Beranda">
            <span class="logo-muscle">MUSCLE</span>
            <span class="logo-verse">VERSE</span>
        </a>

        <div class="auth__panel">
            <nav class="auth__tabs" aria-label="Pilih masuk atau daftar">
                <a href="{{ route('login') }}" @class(['is-active' => $isLogin]) @if($isLogin) aria-current="page" @endif>Masuk</a>
                <a href="{{ route('register') }}" @class(['is-active' => ! $isLogin]) @if(! $isLogin) aria-current="page" @endif>Daftar</a>
            </nav>

            @if (session('status'))
                <p class="auth__alert auth__alert--ok" role="status">{{ session('status') }}</p>
            @endif
            @error('api')
                <p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>
            @enderror

            <form method="POST" action="{{ $isLogin ? route('login.submit') : route('register.submit') }}" class="auth__form" novalidate>
                @csrf

                @unless ($isLogin)
                    <div class="field">
                        <label for="display_name">Nama tampilan</label>
                        <div class="field__box @error('display_name') is-invalid @enderror">
                            <x-icon name="id" :size="24" />
                            <input id="display_name" name="display_name" type="text" value="{{ old('display_name') }}"
                                   maxlength="50" autocomplete="nickname" placeholder="Contoh: Rani" required
                                   @error('display_name') aria-invalid="true" aria-describedby="display_name-error" @enderror>
                        </div>
                        @error('display_name')<p class="field__error" id="display_name-error">{{ $message }}</p>@enderror
                    </div>
                @endunless

                <div class="field">
                    <label for="username">Username</label>
                    <div class="field__box @error('username') is-invalid @enderror">
                        <x-icon name="user" :size="24" />
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                               maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false"
                               placeholder="{{ $isLogin ? 'Username kamu' : 'Contoh: rani_otot' }}" required
                               @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                    </div>
                    @error('username')
                        <p class="field__error" id="username-error">{{ $message }}</p>
                    @else
                        @unless ($isLogin)<p class="field__hint">Huruf, angka, - dan _ tanpa spasi.</p>@endunless
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="field__box @error('password') is-invalid @enderror">
                        <x-icon name="lock" :size="24" />
                        <input id="password" name="password" type="password" maxlength="100"
                               autocomplete="{{ $isLogin ? 'current-password' : 'new-password' }}"
                               placeholder="{{ $isLogin ? 'Password' : 'Minimal 6 karakter' }}" required
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="field__eye" data-toggle-password="password" aria-label="Tampilkan password" aria-pressed="false">
                            <x-icon name="eye" :size="22" />
                        </button>
                    </div>
                    @error('password')<p class="field__error" id="password-error">{{ $message }}</p>@enderror
                </div>

                @unless ($isLogin)
                    <div class="field">
                        <label for="password_confirmation">Ulangi password</label>
                        <div class="field__box">
                            <x-icon name="lock" :size="24" />
                            <input id="password_confirmation" name="password_confirmation" type="password" maxlength="100"
                                   autocomplete="new-password" placeholder="Ketik ulang password" required>
                        </div>
                    </div>
                @endunless

                <button type="submit" class="btn auth__submit" data-submit>{{ $isLogin ? 'Masuk' : 'Buat Akun' }}</button>
            </form>

            <p class="auth__note">
                @if ($isLogin)
                    Lupa password? Minta guru atau admin untuk mereset.
                @else
                    Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>.
                @endif
            </p>
        </div>

        <p class="auth__foot">Data pemain tersimpan di akunmu</p>
    </div>
</section>
@endsection
