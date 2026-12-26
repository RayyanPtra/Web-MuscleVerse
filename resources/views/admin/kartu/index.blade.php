@extends('layouts.admin')

@section('title', 'Kartu')

@php
    $page = (int) ($meta['halaman'] ?? 1);
    $last = (int) ($meta['halaman_terakhir'] ?? 1);
    $query = fn (array $extra = []) => array_filter(array_merge($filters, $extra), fn ($v) => $v !== null && $v !== '');
    $filtered = collect($filters)->except('page')->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
@endphp

@section('content')
<header class="admin-head">
    <div>
        <h1>Isi kartu</h1>
        <p>Ubah judul, isi, dan status kartu yang dipindai di aplikasi. Kartu baru tidak bisa ditambah dari sini karena kodenya tercetak di kartu fisik.</p>
    </div>
</header>

@error('api')<p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>@enderror

<form method="GET" action="{{ route('admin.kartu.index') }}" class="admin-search admin-filter" role="search">
    <div class="field__box">
        <x-icon name="layers" :size="22" />
        <input type="search" name="cari" value="{{ $filters['cari'] ?? '' }}" maxlength="50" placeholder="Cari kode atau judul, mis. MT-L1" aria-label="Cari kartu">
    </div>
    <select name="tipe" aria-label="Tipe kartu">
        <option value="">Semua tipe</option>
        @foreach ($types as $key => $label)
            <option value="{{ $key }}" @selected(($filters['tipe'] ?? '') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="level" aria-label="Level">
        <option value="">Semua level</option>
        @foreach ([1, 2, 3] as $lv)
            <option value="{{ $lv }}" @selected((string) ($filters['level'] ?? '') === (string) $lv)>Level {{ $lv }}</option>
        @endforeach
    </select>
    <select name="aktif" aria-label="Status">
        <option value="">Semua status</option>
        <option value="1" @selected(($filters['aktif'] ?? '') === '1')>Aktif</option>
        <option value="0" @selected(($filters['aktif'] ?? '') === '0')>Nonaktif</option>
    </select>
    <button type="submit" class="btn btn--sm">Terapkan</button>
    @if ($filtered)<a href="{{ route('admin.kartu.index') }}" class="btn btn--cream btn--sm">Reset</a>@endif
</form>

@if ($error)
    <p class="prog__empty prog__empty--err">{{ $error }}</p>
@elseif (! $cards)
    <p class="prog__empty">Tidak ada kartu yang cocok dengan filter ini.</p>
@else
    <p class="admin-count">{{ $meta['total'] ?? count($cards) }} kartu</p>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>Kode</th><th>Judul &amp; cuplikan isi</th><th>Tipe</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @foreach ($cards as $c)
                    <tr @class(['is-muted' => empty($c['aktif'])])>
                        <td class="admin-table__num">{{ $c['kode'] ?? '' }}</td>
                        <td>
                            <b>{{ $c['judul'] ?? '—' }}</b>
                            <p>{{ filled($c['konten'] ?? null) ? $c['konten'] : 'Tanpa isi teks (soal diatur terpisah).' }}</p>
                        </td>
                        <td>
                            <span class="tag tag--type-{{ $c['tipe'] ?? 'x' }}">{{ $types[$c['tipe'] ?? ''] ?? ucfirst($c['tipe'] ?? '-') }}</span>
                            <small class="admin-sub">{{ isset($c['level']) ? 'Level '.$c['level'] : 'Semua level' }}</small>
                        </td>
                        <td><span class="tag {{ ! empty($c['aktif']) ? 'tag--ok' : 'tag--warn' }}">{{ ! empty($c['aktif']) ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="admin-table__act">
                            <a href="{{ route('admin.kartu.edit', $c['id']) }}" class="btn btn--cream btn--sm">Ubah</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($last > 1)
        <nav class="admin-pager" aria-label="Halaman">
            @if ($page > 1)
                <a href="{{ route('admin.kartu.index', $query(['page' => $page - 1])) }}" class="btn btn--cream btn--sm">← Sebelumnya</a>
            @endif
            <span>Halaman {{ $page }} dari {{ $last }}</span>
            @if ($page < $last)
                <a href="{{ route('admin.kartu.index', $query(['page' => $page + 1])) }}" class="btn btn--cream btn--sm">Berikutnya →</a>
            @endif
        </nav>
    @endif
@endif
@endsection
