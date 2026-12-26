@extends('layouts.admin')

@section('title', 'Tim')

@section('content')
<header class="admin-head">
    <div>
        <h1>Anggota tim</h1>
        <p>Ditampilkan di bagian "Tim Kami" pada beranda.</p>
    </div>
    <a href="{{ route('admin.tim.create') }}" class="btn">+ Tambah anggota</a>
</header>

@if ($members->isEmpty())
    <p class="prog__empty">Belum ada anggota. Beranda masih menampilkan kartu "Nama Anggota" sebagai tempat sementara.</p>
@else
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Urutan</th><th>Nama</th><th>Peran</th><th>NIM</th><th><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @foreach ($members as $m)
                    <tr>
                        <td class="admin-table__num">{{ $m->urutan }}</td>
                        <td><b>{{ $m->nama }}</b></td>
                        <td>{{ $m->peran }}</td>
                        <td>{{ $m->nim ?: '—' }}</td>
                        <td class="admin-table__act">
                            <a href="{{ route('admin.tim.edit', $m) }}" class="btn btn--cream btn--sm">Ubah</a>
                            <form method="POST" action="{{ route('admin.tim.destroy', $m) }}" data-confirm="Hapus {{ $m->nama }} dari tim? Tindakan ini tidak bisa dibatalkan.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
