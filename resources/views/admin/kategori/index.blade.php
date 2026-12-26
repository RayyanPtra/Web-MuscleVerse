@extends('layouts.admin')

@section('title', 'Kategori FAQ')

@section('content')
<header class="admin-head">
    <div>
        <h1>Kategori FAQ</h1>
        <p>Kelompok pertanyaan di bagian FAQ beranda. Satu kategori bisa berisi banyak FAQ.</p>
    </div>
    <a href="{{ route('admin.kategori.create') }}" class="btn">+ Tambah kategori</a>
</header>

@if ($kategoriList->isEmpty())
    <p class="prog__empty">Belum ada kategori. FAQ tetap tampil di beranda tanpa pengelompokan.</p>
@else
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Urutan</th><th>Kategori</th><th>Jumlah FAQ</th><th><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @foreach ($kategoriList as $kategori)
                    <tr>
                        <td class="admin-table__num">{{ $kategori->urutan }}</td>
                        <td>
                            <b>{{ $kategori->nama }}</b>
                            @if ($kategori->deskripsi)<p>{{ $kategori->deskripsi }}</p>@endif
                        </td>
                        <td>
                            <a href="{{ route('admin.faq.index', ['kategori' => $kategori->id]) }}" class="tag tag--type-kejadian">{{ $kategori->faqs_count }} FAQ</a>
                        </td>
                        <td class="admin-table__act">
                            <a href="{{ route('admin.kategori.edit', $kategori) }}" class="btn btn--cream btn--sm">Ubah</a>
                            <form method="POST" action="{{ route('admin.kategori.destroy', $kategori) }}"
                                  data-confirm="Hapus kategori &quot;{{ $kategori->nama }}&quot;?{{ $kategori->faqs_count ? ' '.$kategori->faqs_count.' FAQ di dalamnya TIDAK ikut terhapus, hanya menjadi tanpa kategori.' : '' }}">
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
