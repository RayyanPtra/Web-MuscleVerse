@php
    // Ubah path file menjadi URL lengkap (nama file boleh mengandung spasi).
    $viewerData = [
        'materials' => config('muscleverse.materials'),
        'levels' => collect(config('muscleverse.levels'))->map(fn ($level, $num) => [
            'num' => $num,
            'title' => $level['title'],
            'models' => collect($level['models'])->map(fn ($m) => array_merge($m, [
                'url' => asset(implode('/', array_map('rawurlencode', explode('/', $m['file'])))),
            ]))->values(),
        ])->values(),
    ];
@endphp

<div class="viewer3d" id="model-3d" data-viewer3d>
    <div class="viewer3d__levels" role="tablist" aria-label="Pilih level">
        @foreach ($viewerData['levels'] as $level)
            @php($hasModels = count($level['models']) > 0)
            <button type="button" role="tab" data-level="{{ $level['num'] }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}" @disabled(! $hasModels)>
                @unless ($hasModels)<x-icon name="lock" :size="16" />@endunless
                Level {{ $level['num'] }}
                @unless ($hasModels)<small>menyusul</small>@endunless
            </button>
        @endforeach
    </div>

    <div class="viewer3d__models" data-models aria-label="Pilih model"></div>

    <div class="viewer3d__main">
      <div class="viewer3d__col">
        <div class="viewer3d__stage">
            <canvas data-canvas aria-label="Model 3D interaktif"></canvas>
            <div class="viewer3d__tip" data-tip hidden></div>
            <div class="viewer3d__loading" data-loading>
                <span data-loading-text>Model 3D dimuat saat bagian ini terlihat…</span>
                <div class="viewer3d__bar"><i data-loading-bar></i></div>
            </div>
            <p class="viewer3d__hint">Seret untuk memutar · cubit / scroll untuk zoom · ketuk bagian otot</p>
            <button type="button" class="viewer3d__reset" data-reset title="Atur ulang tampilan">Atur ulang</button>
        </div>

        <div class="viewer3d__anim" data-anim-bar hidden>
            <button type="button" class="viewer3d__play" data-play aria-pressed="false">
                <span data-play-icon>▶</span> <span data-play-label>Putar animasi</span>
            </button>
            <p class="viewer3d__caption" data-caption aria-live="polite"></p>
        </div>
      </div>

        <aside class="viewer3d__info">
            <h3 data-title>Model 3D</h3>
            <p data-desc></p>
            <div class="viewer3d__part" data-part>
                <b>Ketuk bagian model</b>
                <span>atau pilih salah satu bagian di bawah untuk melihat penjelasannya.</span>
            </div>
            <b class="viewer3d__label">Bagian model</b>
            <div class="viewer3d__chips" data-parts></div>
        </aside>
    </div>

    <noscript><p class="todo todo--inline">Aktifkan JavaScript untuk melihat model 3D.</p></noscript>
</div>

<script type="application/json" id="viewer3d-data">@json($viewerData)</script>

@push('head')
    <script type="importmap">
        {
            "imports": {
                "three": @json(asset('vendor/three/build/three.module.js')),
                "three/addons/": @json(asset('vendor/three/addons') . '/')
            }
        }
    </script>
@endpush

@push('scripts')
    <script type="module" src="{{ asset('js/viewer3d.js') }}"></script>
@endpush
