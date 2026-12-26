@extends('layouts.admin')

@section('title', 'Pemain')

@php
    $page = (int) ($meta['halaman'] ?? 1);
    $last = (int) ($meta['halaman_terakhir'] ?? 1);
    $date = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y') : '—';
@endphp

@section('content')
<header class="admin-head">
    <div>
        <h1>Akun pemain</h1>
        <p>Akun yang dipakai pemain di aplikasi Muscle Verse. Data diambil langsung dari server API.</p>
    </div>
</header>

@error('api')<p class="auth__alert auth__alert--err" role="alert">{{ $message }}</p>@enderror

<form method="GET" action="{{ route('admin.pemain.index') }}" class="admin-search" role="search">
    <div class="field__box">
        <x-icon name="user" :size="22" />
        <input type="search" name="cari" value="{{ $search }}" maxlength="50" placeholder="Cari username atau nama tampilan" aria-label="Cari pemain">
    </div>
    <button type="submit" class="btn btn--sm">Cari</button>
    @if ($search !== '')<a href="{{ route('admin.pemain.index') }}" class="btn btn--cream btn--sm">Reset</a>@endif
</form>

@if ($error)
    <p class="prog__empty prog__empty--err">{{ $error }}</p>
@elseif (! $players)
    <p class="prog__empty">{{ $search !== '' ? 'Tidak ada pemain yang cocok dengan "'.$search.'".' : 'Belum ada pemain terdaftar.' }}</p>
@else
    <p class="admin-count">{{ $meta['total'] ?? count($players) }} pemain{{ $search !== '' ? ' cocok dengan "'.$search.'"' : '' }}</p>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr><th>ID</th><th>Nama tampilan</th><th>Username</th><th>Terdaftar</th><th><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @foreach ($players as $p)
                    <tr>
                        <td class="admin-table__num">{{ $p['id'] ?? '' }}</td>
                        <td><b>{{ $p['display_name'] ?? '—' }}</b></td>
                        <td>{{ '@'.($p['username'] ?? '') }}</td>
                        <td>{{ $date($p['dibuat'] ?? null) }}</td>
                        <td class="admin-table__act">
                            <a href="{{ route('admin.pemain.edit', $p['id']) }}" class="btn btn--cream btn--sm">Kelola</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($last > 1)
        <nav class="admin-pager" aria-label="Halaman">
            @if ($page > 1)
                <a href="{{ route('admin.pemain.index', array_filter(['cari' => $search, 'page' => $page - 1])) }}" class="btn btn--cream btn--sm">← Sebelumnya</a>
            @endif
            <span>Halaman {{ $page }} dari {{ $last }}</span>
            @if ($page < $last)
                <a href="{{ route('admin.pemain.index', array_filter(['cari' => $search, 'page' => $page + 1])) }}" class="btn btn--cream btn--sm">Berikutnya →</a>
            @endif
        </nav>
    @endif
@endif
@endsection
