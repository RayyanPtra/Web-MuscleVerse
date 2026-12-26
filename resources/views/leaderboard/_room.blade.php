{{-- Hasil satu room. Dipakai di halaman leaderboard dan saat dimuat ulang otomatis. --}}
@if (! $room['ok'])
    <h2 class="prog__title"><x-icon name="warning" :size="24" /> Room {{ $room['code'] }}</h2>
    <p class="prog__empty prog__empty--err">{{ $room['message'] }}</p>
@else
    <div class="lb-room__head">
        <h2 class="prog__title"><x-icon name="users" :size="24" /> Room {{ $room['code'] }}</h2>
        <span class="lb-status lb-status--{{ $room['status']['tone'] }}">{{ $room['status']['label'] }}</span>
    </div>
    <p class="lb__meta">
        {{ $room['jumlah_pemain'] }} pemain
        @if ($room['updated']) · diperbarui {{ $room['updated'] }} @endif
        @if ($room['live']) · dimuat ulang otomatis tiap 30 detik @endif
    </p>

    @if (! $room['players'])
        <p class="prog__empty">Belum ada pemain di room ini.</p>
    @else
        <ol class="lb-room">
            @foreach ($room['players'] as $p)
                <li @class(['lb-room__row', 'is-done' => $p['selesai']])>
                    <span @class(['lb-rank', 'lb-rank--'.$p['urutan_selesai'] => $p['selesai'] && $p['urutan_selesai'] <= 3])>{{ $p['peringkat'] }}</span>
                    <div class="lb-room__body">
                        <div class="lb-room__name">
                            <b>{{ $p['nama'] }}</b>
                            @if ($p['selesai'] && $p['urutan_selesai'])
                                <span class="lb-status lb-status--ok">Juara {{ $p['urutan_selesai'] }}</span>
                            @else
                                <span class="lb-status lb-status--muted">{{ $p['status'] }}</span>
                            @endif
                        </div>

                        @if ($p['selesai'])
                            <small>Lolos gerbang terakhir @if ($p['selesai_at']) pada {{ $p['selesai_at'] }} @endif</small>
                        @else
                            <div class="prog__meter lb-room__meter">
                                <span>Level {{ $p['level'] }} / {{ $p['level_terakhir'] }}</span>
                                <div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $p['progres'] }}" aria-label="Progres menuju gerbang">
                                    <i style="width: {{ $p['progres'] }}%"></i>
                                </div>
                                <span>{{ $p['progres'] }}%</span>
                            </div>
                        @endif

                        <small class="lb-room__stats">{{ $p['jawaban_benar'] }} jawaban benar · {{ $p['menang_battle'] }} menang battle</small>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
@endif
