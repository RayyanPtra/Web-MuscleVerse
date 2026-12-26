@extends('layouts.app')

@section('title', 'Leaderboard — Muscle Verse')
@section('description', 'Peringkat pemain Muscle Verse dari semua permainan, beserta hasil per room.')

@section('content')
<section class="lb">
    <div class="container">
        <header class="lb__head">
            <span class="eyebrow">Papan Peringkat</span>
            <h1>Leaderboard Muscle Verse</h1>
            <p>Peringkat semua pemain dari seluruh permainan. Data diambil langsung dari server game.</p>
        </header>

        <div class="lb__grid">
            {{-- ===== Peringkat global ===== --}}
            <section class="prog lb__main" aria-labelledby="lb-global">
                <h2 class="prog__title" id="lb-global"><x-icon name="trophy" :size="24" /> Peringkat Global</h2>

                @if (! $global['ok'])
                    <p class="prog__empty prog__empty--err">{{ $global['message'] }}</p>
                @elseif (! $global['players'])
                    <p class="prog__empty">Belum ada pemain di leaderboard. Selesaikan permainan bersama minimal {{ $global['min_players'] }} pemain untuk masuk peringkat.</p>
                @else
                    <div class="lb-table__wrap">
                        <table class="lb-table">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Pemain</th>
                                    <th scope="col" class="num">Poin</th>
                                    <th scope="col" class="num">Juara 1</th>
                                    <th scope="col" class="num">Selesai</th>
                                    <th scope="col" class="num">Menang battle</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($global['players'] as $p)
                                    <tr @class(['is-top' => $p['peringkat'] <= 3])>
                                        <td><span @class(['lb-rank', 'lb-rank--'.$p['peringkat'] => $p['peringkat'] <= 3])>{{ $p['peringkat'] }}</span></td>
                                        <td>
                                            <span class="lb-player">
                                                <x-avatar :name="$p['nama']" :size="34" :tone="$loop->index" />
                                                <span>
                                                    <b>{{ $p['nama'] }}</b>
                                                    <small>{{ $p['dimainkan'] }} permainan · {{ $p['jawaban_benar'] }} jawaban benar</small>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="num"><b class="lb-points">{{ $p['poin'] }}</b></td>
                                        <td class="num">{{ $p['juara_1'] }}</td>
                                        <td class="num">{{ $p['selesai'] }}</td>
                                        <td class="num">{{ $p['menang_battle'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="lb__meta">
                        Menampilkan {{ count($global['players']) }} dari {{ $global['total'] }} pemain
                        @if ($global['updated']) · diperbarui {{ $global['updated'] }} @endif
                    </p>
                @endif
            </section>

            <aside class="lb__side">
                {{-- ===== Cari hasil room ===== --}}
                <section class="prog" aria-labelledby="lb-room">
                    <h2 class="prog__title" id="lb-room"><x-icon name="users" :size="24" /> Hasil per Room</h2>
                    <form method="GET" action="{{ route('leaderboard') }}#hasil-room" class="lb-search">
                        <label for="room-code">Kode room</label>
                        <div class="lb-search__row">
                            <input id="room-code" name="room" type="text" value="{{ $code }}" placeholder="MV-4847"
                                   maxlength="20" autocomplete="off" spellcheck="false" required>
                            <button type="submit" class="btn btn--sm">Cari</button>
                        </div>
                        <small>Kode room tampil di aplikasi saat membuat atau bergabung ke permainan.</small>
                    </form>
                </section>

                {{-- ===== Aturan poin ===== --}}
                @if ($global['ok'] && $global['rules'])
                    <section class="prog" aria-labelledby="lb-rules">
                        <h2 class="prog__title" id="lb-rules"><x-icon name="info" :size="24" /> Aturan Poin</h2>
                        <ul class="lb-rules">
                            @foreach ($global['rules'] as $rule)
                                <li><span>{{ $rule['label'] }}</span><b>+{{ $rule['poin'] }}</b></li>
                            @endforeach
                        </ul>
                        <p class="lb__note">
                            Hanya room yang sudah dimulai dan berisi minimal {{ $global['min_players'] }} pemain yang dihitung.
                            Jika poin sama, yang lebih banyak juara 1 lalu jawaban benar berada di atas.
                        </p>
                    </section>
                @endif
            </aside>
        </div>

        @if ($room)
            <section class="prog lb__room" id="hasil-room" aria-live="polite"
                     data-room-live="{{ ($room['live'] ?? false) ? '1' : '0' }}"
                     @if ($room['ok']) data-room-url="{{ route('leaderboard.room', $room['code']) }}" @endif>
                @include('leaderboard._room', ['room' => $room])
            </section>
        @endif
    </div>
</section>
@endsection

@push('scripts')
    <script src="{{ asset('js/leaderboard.js') }}" defer></script>
@endpush
