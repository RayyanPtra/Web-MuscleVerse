@extends('layouts.admin')

@section('title', 'Dasbor')

@section('content')
<header class="admin-head">
    <div>
        <h1>Dasbor</h1>
        <p>Kelola isi website Muscle Verse. Perubahan langsung tampil di beranda.</p>
    </div>
</header>

<div class="admin-cards">
    <a href="{{ route('admin.faq.index') }}" class="admin-card">
        <x-icon name="info" :size="32" />
        <b>{{ $faqCount }}</b>
        <span>Pertanyaan FAQ</span>
        @if ($faqHidden || $faqEmpty)
            <small>
                @if ($faqHidden){{ $faqHidden }} disembunyikan @endif
                @if ($faqHidden && $faqEmpty) · @endif
                @if ($faqEmpty){{ $faqEmpty }} belum dijawab @endif
            </small>
        @endif
    </a>
    <a href="{{ route('admin.kategori.index') }}" class="admin-card">
        <x-icon name="book" :size="32" />
        <b>{{ $kategoriCount }}</b>
        <span>Kategori FAQ</span>
        @if ($faqTanpaKategori)<small>{{ $faqTanpaKategori }} FAQ belum berkategori</small>@endif
    </a>
    <a href="{{ route('admin.tim.index') }}" class="admin-card">
        <x-icon name="users" :size="32" />
        <b>{{ $teamCount }}</b>
        <span>Anggota tim</span>
        @unless ($teamCount)<small>Belum diisi: beranda masih menampilkan "menyusul"</small>@endunless
    </a>
    <a href="{{ route('admin.kartu.index') }}" class="admin-card">
        <x-icon name="layers" :size="32" />
        <b>API</b>
        <span>Isi kartu</span>
        <small>Ubah judul, isi materi, dan status aktif kartu AR</small>
    </a>
    <a href="{{ route('admin.pemain.index') }}" class="admin-card">
        <x-icon name="user" :size="32" />
        <b>API</b>
        <span>Akun pemain</span>
        <small>Cari, ubah, reset password, atau hapus akun pemain</small>
    </a>
</div>

<p class="admin-note">Akun pemain disimpan di server API tim. Perubahan dari panel ini langsung berlaku di aplikasi Muscle Verse.</p>
@endsection
