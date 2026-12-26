@extends('layouts.app')

@section('title', 'Akun Saya — Muscle Verse')
@section('body_class', 'page-auth')

@php
    $sections = [
        'rooms'  => ['icon' => 'users',  'title' => 'Room yang masih berjalan', 'empty' => 'Belum ada room yang berjalan. Mulai permainan baru lewat aplikasi Muscle Verse.'],
        'levels' => ['icon' => 'layers', 'title' => 'Progres level',            'empty' => 'Belum ada data level.'],
    ];
    $lib = $progress['library'];
@endphp

@section('content')
<section class="account">
    <div class="container account__grid">

        {{-- ===== Kolom kiri: profil ===== --}}
        <aside class="account__side">
            @if (session('status'))
                <p class="auth__alert auth__alert--ok" role="status">{{ session('status') }}</p>
            @endif

            <div class="auth__panel account__profile">
                <div class="profile__avatar"><x-avatar :name="$player['display_name'] ?? '?'" :size="84" /></div>
                <h1 class="profile__name">{{ $player['display_name'] }}</h1>
                <p class="profile__user">{{ '@' . $player['username'] }}</p>

                @if ($progress['me']['ok'] && $progress['me']['fields'])
                    <dl class="profile__list">
                        @foreach ($progress['me']['fields'] as $label => $value)
                            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                @endif

                <div class="profile__actions">
                    <a href="{{ route('home') }}" class="btn btn--cream">Beranda</a>
                    <a href="{{ route('guidebook') }}" class="btn btn--cream">Guidebook</a>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn--danger profile__logout"><x-icon name="logout" :size="20" /> Keluar akun</button>
                </form>
            </div>
        </aside>

        {{-- ===== Kolom kanan: progres ===== --}}
        <div class="account__main">
            <header class="account__head">
                <span class="eyebrow">Progres Permainan</span>
                <h2>Sudah sampai mana petualanganmu?</h2>
                <p>Data diambil langsung dari akunmu di aplikasi Muscle Verse.</p>
            </header>

            @unless ($hasToken)
                <p class="auth__alert auth__alert--err">Token akun tidak ditemukan, jadi progres belum bisa dimuat. Coba keluar lalu masuk lagi.</p>
            @endunless

            {{-- Pustaka materi --}}
            <section class="prog">
                <h3 class="prog__title"><x-icon name="book" :size="24" /> Pustaka Materi</h3>
                @if (! $lib['ok'])
                    <p class="prog__empty prog__empty--err">{{ $lib['error'] }}</p>
                @else
                    @if ($lib['total'])
                        @php($pct = min(100, round(($lib['opened'] ?? 0) / $lib['total'] * 100)))
                        <div class="prog__meter">
                            <span>Dibuka <b>{{ $lib['opened'] ?? 0 }} / {{ $lib['total'] }}</b></span>
                            <div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $lib['total'] }}" aria-valuenow="{{ $lib['opened'] ?? 0 }}" aria-label="Kartu dibuka">
                                <i style="width: {{ $pct }}%"></i>
                            </div>
                        </div>
                    @endif

                    @if ($lib['levels'])
                        <p class="pgroup__hint">Klik kartu yang sudah dibuka untuk membaca isinya.</p>
                        <div class="plevels">
                            @foreach ($lib['levels'] as $lv)
                                <details class="plevel" @if ($loop->first) open @endif>
                                    <summary class="plevel__head">
                                        <span class="plevel__no">Lv {{ $lv['number'] }}</span>
                                        <b>{{ $lv['name'] }}</b>
                                        <span class="plevel__count">{{ $lv['opened'] }} / {{ $lv['total'] }}</span>
                                    </summary>

                                    @if ($lv['opened'] === 0)
                                        <p class="prog__empty">Belum ada kartu di level ini yang dibuka. Scan kartunya di aplikasi.</p>
                                    @endif

                                    @foreach ($lv['groups'] as $type => $group)
                                        <h4 class="pgroup__title">{{ $group['label'] }} <small>{{ $group['opened'] }} / {{ count($group['cards']) }} dibuka</small></h4>
                                        <div class="lcards">
                                            @foreach ($group['cards'] as $c)
                                                @if ($c['open'])
                                                    <details @class(['lcard', 'lcard--'.$type])>
                                                        <summary>
                                                            <small class="lcard__code">{{ $c['code'] }}</small>
                                                            <b>{{ $c['title'] }}</b>
                                                            @if ($c['status'])
                                                                <span class="lcard__status lcard__status--{{ $c['status']['tone'] }}">{{ $c['status']['label'] }}</span>
                                                            @endif
                                                        </summary>
                                                        <div class="lcard__body">
                                                            @if ($c['content'])
                                                                <p>{!! nl2br(e($c['content'])) !!}</p>
                                                            @endif
                                                            @if ($c['question'])
                                                                <p class="lcard__q">{{ $c['question']['text'] }}</p>
                                                                <ul class="lcard__opts">
                                                                    @foreach ($c['question']['options'] as $opt)
                                                                        <li>{{ $opt }}</li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                            <p class="lcard__meta">
                                                                @if ($c['opened_at']) Dibuka {{ $c['opened_at'] }} @endif
                                                                @if ($c['question'] && $c['question']['level']) · {{ $c['question']['level'] }} @endif
                                                                @if ($c['attempts'] !== null) · {{ $c['attempts'] }}× mencoba @endif
                                                            </p>
                                                        </div>
                                                    </details>
                                                @else
                                                    <div class="lcard lcard--locked" title="Belum dibuka">
                                                        <small class="lcard__code"><x-icon name="lock" :size="14" /> {{ $c['code'] }}</small>
                                                        <b>{{ $c['title'] }}</b>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endforeach
                                </details>
                            @endforeach
                        </div>
                    @else
                    @forelse ($lib['items'] as $item)
                        @if ($loop->first)<div class="prog__cards">@endif
                        <article @class(['pcard', 'pcard--locked' => $item['locked']])>
                            <b>{{ $item['title'] }}</b>
                            @foreach ($item['fields'] as $label => $value)
                                <span><small>{{ $label }}</small> {{ $value }}</span>
                            @endforeach
                        </article>
                        @if ($loop->last)</div>@endif
                    @empty
                        <p class="prog__empty">Belum ada kartu yang dibuka. Scan kartu di aplikasi untuk mengisi pustakamu.</p>
                    @endforelse
                    @endif
                @endif
            </section>

            {{-- Room aktif (format API Muscle Verse) --}}
            @if (! empty($progress['rooms']['custom']))
                <section class="prog">
                    <h3 class="prog__title"><x-icon name="users" :size="24" /> Room yang masih berjalan <span class="prog__count">{{ count($progress['rooms']['items']) }}</span></h3>
                    <div class="rooms">
                        @forelse ($progress['rooms']['items'] as $room)
                            <article class="room">
                                <header class="room__head">
                                    <b class="room__code">{{ $room['code'] }}</b>
                                    <span class="tag tag--{{ $room['status']['tone'] }}">{{ $room['status']['label'] }}</span>
                                    @if ($room['expiring'])<span class="tag tag--warn">Segera berakhir</span>@endif
                                </header>
                                <p class="room__level">Level {{ $room['level'] }}@if ($room['level_name']) · {{ $room['level_name'] }}@endif</p>
                                <ul class="rres">
                                    @foreach ($room['resources'] as $r)
                                        <li style="--res: {{ $r['color'] }}">
                                            <span class="rres__name"><x-icon :name="$r['icon']" :size="18" /> {{ $r['name'] }}</span>
                                            <span class="rres__val">{{ $r['have'] }}@if ($r['need'] !== null)<small> / {{ $r['need'] }}</small>@endif</span>
                                            @if ($r['pct'] !== null)
                                                <span class="rres__bar"><i style="width: {{ $r['pct'] }}%"></i></span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($room['ready'])
                                    <p class="room__ready"><x-icon name="check" :size="16" /> Resource cukup untuk naik level</p>
                                @endif
                                <p class="room__meta">
                                    @if ($room['last']) Aktif {{ $room['last'] }} @endif
                                    @if ($room['expires']) · berakhir {{ $room['expires'] }} @endif
                                </p>
                            </article>
                        @empty
                            <p class="prog__empty">{{ $sections['rooms']['empty'] }}</p>
                        @endforelse
                    </div>
                </section>
                @php(\Illuminate\Support\Arr::forget($sections, 'rooms'))
            @endif

            {{-- Daftar level + syarat resource --}}
            @if (! empty($progress['levels']['custom']))
                <section class="prog">
                    <h3 class="prog__title"><x-icon name="layers" :size="24" /> Level & syarat resource</h3>
                    <div class="prog__list">
                        @foreach ($progress['levels']['items'] as $lv)
                            <article class="prow">
                                <div class="prow__badge prow__badge--num">{{ $lv['number'] }}</div>
                                <div class="prow__body">
                                    <b>{{ $lv['name'] }}</b>
                                    @if ($lv['desc'])<p class="prow__desc">{{ $lv['desc'] }}</p>@endif
                                    <div class="prog__chips">
                                        @foreach ($lv['needs'] as $n)
                                            <span class="need" style="--res: {{ $n['color'] }}"><x-icon :name="$n['icon']" :size="16" /> {{ $n['need'] }} {{ $n['name'] }}</span>
                                        @endforeach
                                        @if ($lv['rooms'])
                                            <span class="need need--play">Sedang dimainkan di {{ $lv['rooms'] }} room</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
                @php(\Illuminate\Support\Arr::forget($sections, 'levels'))
            @endif

            {{-- Room & level (tampilan umum bila format API lain) --}}
            @foreach ($sections as $key => $meta)
                @php($sec = $progress[$key])
                <section class="prog">
                    <h3 class="prog__title"><x-icon :name="$meta['icon']" :size="24" /> {{ $meta['title'] }}</h3>
                    @if (! $sec['ok'])
                        <p class="prog__empty prog__empty--err">{{ $sec['error'] }}</p>
                    @else
                        @if ($sec['summary'])
                            <div class="prog__chips">
                                @foreach ($sec['summary'] as $label => $value)
                                    <span><small>{{ $label }}</small> {{ $value }}</span>
                                @endforeach
                            </div>
                        @endif
                        @forelse ($sec['items'] as $item)
                            @if ($loop->first)<div class="prog__list">@endif
                            <article @class(['prow', 'prow--locked' => $item['locked']])>
                                <div class="prow__badge">
                                    <x-icon :name="$item['locked'] ? 'lock' : ($key === 'rooms' ? 'users' : 'check')" :size="26" />
                                </div>
                                <div class="prow__body">
                                    <b>{{ $item['title'] }}</b>
                                    <div class="prog__chips">
                                        @foreach ($item['fields'] as $label => $value)
                                            <span><small>{{ $label }}</small> {{ $value }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </article>
                            @if ($loop->last)</div>@endif
                        @empty
                            <p class="prog__empty">{{ $meta['empty'] }}</p>
                        @endforelse
                    @endif
                </section>
            @endforeach

            {{-- Hanya muncul di laptop (APP_ENV=local): bantu tim melihat format JSON asli --}}
            @if ($raw)
                <details class="rawjson">
                    <summary>Data mentah API (hanya tampil di mode lokal)</summary>
                    <p>Salin isi ini untuk merapikan tampilan progres sesuai format API. Bagian ini tidak muncul di server produksi.</p>
                    @foreach ($raw as $key => $res)
                        <h4>GET /api/{{ \App\Services\MuscleVerseApi::PROGRESS_ENDPOINTS[$key] }} <small>(status {{ $res['status'] }})</small></h4>
                        <pre>{{ json_encode($res['json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endforeach
                </details>
            @endif
        </div>
    </div>
</section>
@endsection
