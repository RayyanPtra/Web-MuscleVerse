@extends('layouts.admin')

@section('title', 'FAQ')

@section('content')
<header class="admin-head">
    <div>
        <h1>FAQ</h1>
        <p>Pertanyaan yang tampil di bagian FAQ beranda, diurutkan dari angka urutan terkecil.</p>
    </div>
    <a href="{{ route('admin.faq.create') }}" class="btn">+ Tambah pertanyaan</a>
</header>

@if ($kategoriList->isNotEmpty())
    <form method="GET" action="{{ route('admin.faq.index') }}" class="admin-search admin-filter">
        <label for="filter-kategori" class="sr-only">Filter kategori</label>
        <select id="filter-kategori" name="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($kategoriList as $k)
                <option value="{{ $k->id }}" @selected($kategoriId === $k->id)>{{ $k->nama }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn--cream btn--sm">Terapkan</button></noscript>
        @if ($kategoriId)<a href="{{ route('admin.faq.index') }}" class="btn btn--cream btn--sm">Hapus filter</a>@endif
    </form>
@endif

@if ($faqs->isEmpty())
    <p class="prog__empty">{{ $kategoriId ? 'Belum ada pertanyaan di kategori ini.' : 'Belum ada pertanyaan. Bagian FAQ di beranda disembunyikan sampai ada isinya.' }}</p>
@else
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Urutan</th><th>Pertanyaan &amp; jawaban</th><th>Kategori</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @foreach ($faqs as $faq)
                    <tr>
                        <td class="admin-table__num">{{ $faq->urutan }}</td>
                        <td>
                            <b>{{ $faq->pertanyaan }}</b>
                            <p>{{ $faq->jawaban ? \Illuminate\Support\Str::limit($faq->jawaban, 140) : 'Belum dijawab (tampil "Menyusul.")' }}</p>
                            @if ($faq->pembuat)<span class="admin-sub">Ditambahkan oleh {{ $faq->pembuat->name }}</span>@endif
                        </td>
                        <td>{{ $faq->kategori?->nama ?? '—' }}</td>
                        <td>
                            <span class="tag {{ $faq->tampil ? 'tag--ok' : 'tag--idle' }}">{{ $faq->tampil ? 'Tampil' : 'Disembunyikan' }}</span>
                        </td>
                        <td class="admin-table__act">
                            <a href="{{ route('admin.faq.edit', $faq) }}" class="btn btn--cream btn--sm">Ubah</a>
                            <form method="POST" action="{{ route('admin.faq.destroy', $faq) }}" data-confirm="Hapus pertanyaan &quot;{{ $faq->pertanyaan }}&quot;? Tindakan ini tidak bisa dibatalkan.">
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
