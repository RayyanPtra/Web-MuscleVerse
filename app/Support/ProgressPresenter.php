<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Mengubah JSON progres dari API menjadi data yang siap ditampilkan.
 * Dibuat longgar agar tetap tampil walau nama field API berbeda-beda.
 * Setelah format API pasti, tampilan khusus bisa ditambahkan di view.
 */
class ProgressPresenter
{
    /** Field yang tidak perlu ditampilkan ke pemain. */
    private const HIDDEN = ['id', 'password', 'token', 'remember_token', 'deleted_at', 'pivot', 'email_verified_at'];

    /** Field yang dipakai sebagai judul kartu, urut prioritas. */
    private const TITLE_KEYS = ['title', 'judul', 'name', 'nama', 'room_code', 'code', 'kode', 'level_name'];

    /** Label ramah untuk field yang umum. */
    private const LABELS = [
        'atp' => 'ATP', 'ca' => 'Ca²⁺', 'ca2' => 'Ca²⁺', 'calcium' => 'Ca²⁺', 'kalsium' => 'Ca²⁺',
        'glucose' => 'Glukosa', 'glukosa' => 'Glukosa',
        'level' => 'Level', 'current_level' => 'Level saat ini', 'level_number' => 'Level',
        'room_code' => 'Kode room', 'code' => 'Kode', 'status' => 'Status', 'type' => 'Jenis', 'category' => 'Kategori',
        'players_count' => 'Jumlah pemain', 'player_count' => 'Jumlah pemain', 'players' => 'Pemain',
        'score' => 'Skor', 'total_score' => 'Total skor', 'rank' => 'Peringkat',
        'unlocked' => 'Terbuka', 'is_unlocked' => 'Terbuka', 'is_locked' => 'Terkunci', 'locked' => 'Terkunci',
        'is_correct' => 'Benar', 'completed' => 'Selesai', 'is_completed' => 'Selesai',
        'last_played_at' => 'Terakhir main', 'last_activity_at' => 'Aktivitas terakhir', 'expires_at' => 'Kedaluwarsa',
        'created_at' => 'Dibuat', 'updated_at' => 'Diperbarui', 'started_at' => 'Mulai', 'finished_at' => 'Selesai pada',
        'display_name' => 'Nama tampilan', 'username' => 'Username', 'role' => 'Peran',
        'total' => 'Total', 'unlocked_count' => 'Dibuka', 'opened' => 'Dibuka',
    ];

    /**
     * @param array<string, array{ok: bool, status: int, json: array}> $raw
     */
    public function build(array $raw): array
    {
        $levelsRes = $raw['levels'] ?? null;
        $roomsRes = $raw['rooms'] ?? null;
        $levelList = $this->usable($levelsRes) ? $this->listAt($levelsRes['json'], 'level') : null;
        $roomList = $this->usable($roomsRes) ? $this->listAt($roomsRes['json'], 'room') : null;

        $levelInfo = [];
        foreach ($levelList ?? [] as $i => $lv) {
            if (is_array($lv)) {
                $levelInfo[(int) ($lv['urutan'] ?? $i + 1)] = $lv;
            }
        }
        $palette = $this->palette($this->usable($levelsRes) ? ($this->listAt($levelsRes['json'], 'resource') ?? []) : []);

        return [
            'me' => $this->me($raw['me'] ?? null),
            'rooms' => $roomList !== null ? $this->rooms($roomList, $levelInfo, $palette) : $this->collection($roomsRes),
            'levels' => $levelList !== null ? $this->levels($levelInfo, $roomList ?? [], $palette) : $this->collection($levelsRes),
            'library' => $this->library($raw['library'] ?? null),
        ];
    }

    // ===== Format khusus API Muscle Verse ===================================

    /** Profil /me: {"user": {...}, "pustaka": {"dibuka", "total"}, "room_aktif": n} */
    private function me(?array $res): array
    {
        $section = $this->single($res);
        if (! $section['ok']) {
            return $section;
        }
        $json = $res['json'];
        $stats = [];
        if (is_array($json['pustaka'] ?? null) && isset($json['pustaka']['dibuka'])) {
            $stats['Kartu dibuka'] = $json['pustaka']['dibuka'].(isset($json['pustaka']['total']) ? ' / '.$json['pustaka']['total'] : '');
        }
        if (isset($json['room_aktif']) && is_scalar($json['room_aktif'])) {
            $stats['Room aktif'] = (string) $json['room_aktif'];
        }
        if ($stats !== []) {
            $extra = Arr::except($json, ['user', 'pustaka', 'room_aktif', 'message', 'success', 'status']);
            $section['fields'] = $stats + $this->fields($extra);
        }

        return $section;
    }

    /** Room aktif: kode, status, level saat ini, resource dibanding syarat level. */
    private function rooms(array $list, array $levelInfo, array $palette): array
    {
        $items = [];
        foreach ($list as $room) {
            if (! is_array($room)) {
                continue;
            }
            $levelNo = (int) ($room['level_saat_ini'] ?? 1);
            $needs = [];
            foreach ((array) ($levelInfo[$levelNo]['syarat'] ?? []) as $s) {
                if (is_array($s) && isset($s['kode'])) {
                    $needs[strtoupper($s['kode'])] = (int) ($s['butuh'] ?? 0);
                }
            }

            $resources = [];
            foreach ((array) ($room['resource'] ?? []) as $r) {
                if (! is_array($r) || ! isset($r['kode'])) {
                    continue;
                }
                $code = strtoupper((string) $r['kode']);
                $have = (int) ($r['jumlah'] ?? 0);
                $need = $needs[$code] ?? null;
                $resources[] = $this->resourceView($code, $r, $palette) + [
                    'have' => $have,
                    'need' => $need,
                    'pct' => $need ? min(100, (int) round($have / $need * 100)) : null,
                ];
            }

            $expires = $this->carbon($room['expires_at'] ?? null);
            $last = $this->carbon($room['aktivitas_terakhir'] ?? null);
            $status = strtolower((string) ($room['status'] ?? ''));

            $items[] = [
                'code' => (string) ($room['kode'] ?? '—'),
                'status' => match ($status) {
                    'berjalan' => ['label' => 'Berjalan', 'tone' => 'ok'],
                    'menunggu' => ['label' => 'Menunggu pemain', 'tone' => 'idle'],
                    default => ['label' => Str::ucfirst(str_replace('_', ' ', $status ?: 'aktif')), 'tone' => 'idle'],
                },
                'level' => $levelNo,
                'level_name' => (string) ($levelInfo[$levelNo]['nama'] ?? ''),
                'resources' => $resources,
                'ready' => $resources !== [] && collect($resources)->every(fn ($r) => $r['need'] === null || $r['have'] >= $r['need']),
                'last' => $last?->diffForHumans(),
                'expires' => $expires?->translatedFormat('j M Y'),
                'expiring' => $expires !== null && $expires->isBefore(now()->addDays(3)),
            ];
        }

        return ['ok' => true, 'custom' => true, 'items' => $items, 'summary' => [], 'fields' => []];
    }

    /** Daftar level + syarat resource untuk lulus. */
    private function levels(array $levelInfo, array $rooms, array $palette): array
    {
        $playing = [];
        foreach ($rooms as $room) {
            if (is_array($room)) {
                $n = (int) ($room['level_saat_ini'] ?? 0);
                $playing[$n] = ($playing[$n] ?? 0) + 1;
            }
        }

        $items = [];
        foreach ($levelInfo as $no => $lv) {
            $needs = [];
            foreach ((array) ($lv['syarat'] ?? []) as $s) {
                if (is_array($s) && isset($s['kode'])) {
                    $needs[] = $this->resourceView(strtoupper($s['kode']), $s, $palette) + ['need' => (int) ($s['butuh'] ?? 0)];
                }
            }
            $items[] = [
                'number' => $no,
                'name' => (string) ($lv['nama'] ?? 'Level '.$no),
                'desc' => (string) ($lv['deskripsi'] ?? ''),
                'needs' => $needs,
                'rooms' => $playing[$no] ?? 0,
            ];
        }

        return ['ok' => true, 'custom' => true, 'items' => $items, 'summary' => [], 'fields' => []];
    }

    /** Warna & nama resource dari /levels → [KODE => [...]] */
    private function palette(array $resources): array
    {
        $out = [];
        foreach ($resources as $r) {
            if (is_array($r) && isset($r['kode'])) {
                $out[strtoupper($r['kode'])] = $r;
            }
        }

        return $out;
    }

    private function resourceView(string $code, array $r, array $palette): array
    {
        $info = ($palette[$code] ?? []) + $r;
        $color = (string) ($info['warna'] ?? '');

        return [
            'code' => $code,
            'name' => (string) ($info['nama'] ?? $code),
            // Hanya terima warna hex agar aman dipakai di atribut style
            'color' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $color) ? $color : '#ffc53d',
            'icon' => match ($code) { 'ATP' => 'atp', 'CA' => 'ca', 'GLUKOSA' => 'glukosa', default => 'info' },
        ];
    }

    private function listAt(array $json, string $key): ?array
    {
        $value = $json[$key] ?? null;

        return is_array($value) && array_is_list($value) ? $value : null;
    }

    private function carbon(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->timezone(config('app.timezone'))->locale('id');
        } catch (\Throwable) {
            return null;
        }
    }

    /** Data satu objek, misalnya profil. */
    private function single(?array $res): array
    {
        if (! $this->usable($res)) {
            return $this->failed($res);
        }

        $json = $res['json'];
        $obj = $this->firstArray($json, ['data.user', 'user', 'data', 'player']) ?? Arr::except($json, ['message', 'success', 'status']);

        return ['ok' => true, 'fields' => $this->fields(Arr::except($obj, ['username', 'display_name', 'name']))];
    }

    /** Daftar item, misalnya room atau level. */
    private function collection(?array $res): array
    {
        if (! $this->usable($res)) {
            return $this->failed($res);
        }

        [$items, $summary] = $this->split($res['json']);

        return ['ok' => true, 'items' => array_map(fn ($item) => $this->item($item), $items), 'summary' => $this->fields($summary)];
    }

    /** Urutan & label jenis kartu di pustaka. */
    private const CARD_TYPES = [
        'materi' => 'Materi',
        'pengetahuan' => 'Pengetahuan',
        'tantangan' => 'Tantangan',
        'kejadian' => 'Kejadian',
    ];

    /** Status jawaban kartu tantangan → [label, kelas warna]. */
    private const CARD_STATUS = [
        'benar' => ['Benar', 'ok'],
        'belum_tepat' => ['Coba lagi', 'retry'],
        'salah' => ['Coba lagi', 'retry'],
        'belum_dijawab' => ['Belum dijawab', 'idle'],
    ];

    /** Pustaka materi: daftar kartu + jumlah dibuka / total. */
    private function library(?array $res): array
    {
        if ($this->usable($res) && is_array($res['json']['level'] ?? null) && array_is_list($res['json']['level'])) {
            return $this->libraryByLevel($res['json']['level']);
        }

        $section = $this->collection($res);
        if (! $section['ok']) {
            return $section;
        }

        [$items, $summary] = $this->split($res['json']);
        $flat = Arr::dot($summary);

        $opened = $this->firstNumber($flat, ['unlocked', 'unlocked_count', 'opened', 'opened_count', 'dibuka', 'collected', 'progress.unlocked']);
        $total = $this->firstNumber($flat, ['total', 'total_cards', 'total_count', 'max', 'progress.total']);

        if ($opened === null && $items !== []) {
            $opened = count(array_filter($items, fn ($i) => is_array($i) && $this->isUnlocked($i)));
        }
        $total ??= $items !== [] ? count($items) : null;

        $section['opened'] = $opened;
        $section['total'] = $total;
        $section['levels'] = [];

        return $section;
    }

    /**
     * Format API: {"level": [{urutan, nama, jumlah_dibuka, jumlah_total, kartu: [...]}]}
     */
    private function libraryByLevel(array $levels): array
    {
        $out = [];
        $opened = 0;
        $total = 0;

        foreach ($levels as $i => $level) {
            if (! is_array($level)) {
                continue;
            }
            $cards = array_values(array_filter((array) ($level['kartu'] ?? []), 'is_array'));
            $lvOpened = (int) ($level['jumlah_dibuka'] ?? count(array_filter($cards, fn ($c) => ! empty($c['dibuka']))));
            $lvTotal = (int) ($level['jumlah_total'] ?? count($cards));
            $opened += $lvOpened;
            $total += $lvTotal;

            $groups = [];
            foreach ($cards as $card) {
                $type = strtolower((string) ($card['tipe'] ?? 'lainnya'));
                $groups[$type] ??= ['label' => self::CARD_TYPES[$type] ?? Str::ucfirst($type), 'opened' => 0, 'cards' => []];
                $groups[$type]['cards'][] = $this->card($card);
                $groups[$type]['opened'] += ! empty($card['dibuka']) ? 1 : 0;
            }
            // Urutkan sesuai CARD_TYPES, jenis lain di belakang
            $order = array_flip(array_keys(self::CARD_TYPES));
            uksort($groups, fn ($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

            $out[] = [
                'number' => $level['urutan'] ?? $i + 1,
                'name' => (string) ($level['nama'] ?? 'Level '.($i + 1)),
                'opened' => $lvOpened,
                'total' => $lvTotal,
                'groups' => $groups,
            ];
        }

        return ['ok' => true, 'items' => [], 'fields' => [], 'summary' => [], 'opened' => $opened, 'total' => $total, 'levels' => $out];
    }

    private function card(array $card): array
    {
        $open = ! empty($card['dibuka']);
        $status = self::CARD_STATUS[strtolower((string) ($card['status'] ?? ''))] ?? null;
        $question = $card['soal'] ?? null;

        return [
            'code' => (string) ($card['kode'] ?? ''),
            'title' => (string) ($card['judul'] ?? $card['kode'] ?? 'Kartu'),
            'open' => $open,
            'content' => $open && is_string($card['konten'] ?? null) ? $card['konten'] : null,
            'opened_at' => $open && ! empty($card['dibuka_at']) ? $this->shortDate($card['dibuka_at']) : null,
            'status' => $status ? ['label' => $status[0], 'tone' => $status[1]] : null,
            'attempts' => isset($card['percobaan']) ? (int) $card['percobaan'] : null,
            'question' => $open && is_array($question) ? [
                'text' => (string) ($question['teks'] ?? ''),
                'level' => isset($question['tingkat']) ? Str::ucfirst((string) $question['tingkat']) : null,
                'options' => array_values(array_filter(array_map(
                    fn ($o) => is_array($o) ? trim(($o['kode'] ?? '').'. '.($o['teks'] ?? ''), '. ') : null,
                    (array) ($question['opsi'] ?? [])
                ))),
            ] : null,
        ];
    }

    private function shortDate(mixed $value): ?string
    {
        try {
            return Carbon::parse($value)->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y');
        } catch (\Throwable) {
            return null;
        }
    }

    // ---------------------------------------------------------------------

    private function usable(?array $res): bool
    {
        return $res !== null && $res['ok'];
    }

    private function failed(?array $res): array
    {
        $status = $res['status'] ?? 0;
        $message = match (true) {
            $status === 0 => 'Server tidak dapat dihubungi.',
            $status === 404 => 'Data ini belum tersedia di server.',
            $status >= 500 => 'Server sedang bermasalah (kode '.$status.').',
            default => (string) ($res['json']['message'] ?? 'Data tidak dapat dimuat (kode '.$status.').'),
        };

        return ['ok' => false, 'error' => $message, 'items' => [], 'fields' => [], 'summary' => []];
    }

    /**
     * Pisahkan daftar item dari ringkasan di sekitarnya.
     *
     * @return array{0: array<int, mixed>, 1: array<string, mixed>}
     */
    private function split(array $json): array
    {
        if (array_is_list($json)) {
            return [$json, []];
        }

        foreach (['data', 'items', 'rooms', 'levels', 'library', 'cards', 'data.items', 'data.rooms', 'data.levels', 'data.cards', 'data.library'] as $key) {
            $value = Arr::get($json, $key);
            if (is_array($value) && array_is_list($value)) {
                $summary = Arr::except($json, ['message', 'success', 'status', $key]);
                if (str_starts_with($key, 'data.')) {
                    $summary = array_merge(Arr::except($json, ['message', 'success', 'status', 'data']), Arr::except($json['data'], [substr($key, 5)]));
                }

                return [$value, $summary];
            }
        }

        // Tidak ada daftar: tampilkan sebagai satu item
        $obj = is_array($json['data'] ?? null) ? $json['data'] : Arr::except($json, ['message', 'success', 'status']);

        return [$obj === [] ? [] : [$obj], []];
    }

    private function item(mixed $item): array
    {
        if (! is_array($item)) {
            return ['title' => $this->format($item), 'fields' => []];
        }

        $title = null;
        foreach (self::TITLE_KEYS as $key) {
            if (isset($item[$key]) && is_scalar($item[$key]) && $item[$key] !== '') {
                $title = (string) $item[$key];
                $item = Arr::except($item, [$key]);
                break;
            }
        }

        $level = $item['level'] ?? $item['level_number'] ?? null;
        if ($title === null && is_scalar($level)) {
            $title = 'Level '.$level;
        }

        return [
            'title' => $title ?? 'Data',
            'locked' => $this->isLocked($item),
            'fields' => $this->fields($item),
        ];
    }

    /**
     * Ubah objek menjadi daftar [label => nilai] (satu tingkat ke dalam).
     *
     * @return array<string, string>
     */
    private function fields(array $obj, string $prefix = ''): array
    {
        $out = [];
        foreach ($obj as $key => $value) {
            $key = (string) $key;
            if (in_array($key, self::HIDDEN, true) || Str::endsWith($key, '_id')) {
                continue;
            }
            $label = trim($prefix.' '.$this->label($key));

            if (is_array($value)) {
                if ($value === []) {
                    continue;
                }
                if (array_is_list($value)) {
                    $out[$label] = $this->listText($value);
                } elseif ($prefix === '') {
                    $out += $this->fields($value, $this->label($key));
                }
                continue;
            }

            $out[$label] = $this->format($value, $key);
        }

        return $out;
    }

    private function listText(array $list): string
    {
        $parts = array_map(function ($v) {
            if (is_array($v)) {
                foreach (array_merge(self::TITLE_KEYS, ['display_name', 'username']) as $k) {
                    if (isset($v[$k]) && is_scalar($v[$k])) {
                        return (string) $v[$k];
                    }
                }

                return '…';
            }

            return $this->format($v);
        }, $list);

        return count($parts).' · '.Str::limit(implode(', ', $parts), 80);
    }

    private function label(string $key): string
    {
        return self::LABELS[strtolower($key)] ?? Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake($key)));
    }

    private function format(mixed $value, string $key = ''): string
    {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2})/', $value)) {
            try {
                $date = Carbon::parse($value)->timezone(config('app.timezone'))->locale('id');

                return $date->translatedFormat('j M Y, H:i').' ('.$date->diffForHumans().')';
            } catch (\Throwable) {
                return $value;
            }
        }

        return (string) $value;
    }

    private function isUnlocked(array $item): bool
    {
        foreach (['unlocked', 'is_unlocked', 'opened', 'is_opened', 'collected'] as $k) {
            if (array_key_exists($k, $item)) {
                return (bool) $item[$k];
            }
        }
        $status = strtolower((string) ($item['status'] ?? ''));

        return in_array($status, ['unlocked', 'opened', 'dibuka', 'benar', 'correct', 'completed', 'selesai'], true);
    }

    private function isLocked(array $item): bool
    {
        foreach (['locked', 'is_locked'] as $k) {
            if (array_key_exists($k, $item)) {
                return (bool) $item[$k];
            }
        }
        foreach (['unlocked', 'is_unlocked'] as $k) {
            if (array_key_exists($k, $item)) {
                return ! $item[$k];
            }
        }

        return in_array(strtolower((string) ($item['status'] ?? '')), ['locked', 'terkunci'], true);
    }

    private function firstArray(array $json, array $keys): ?array
    {
        foreach ($keys as $key) {
            $value = Arr::get($json, $key);
            if (is_array($value) && ! array_is_list($value)) {
                return $value;
            }
        }

        return null;
    }

    private function firstNumber(array $flat, array $keys): ?int
    {
        foreach ($keys as $key) {
            if (isset($flat[$key]) && is_numeric($flat[$key])) {
                return (int) $flat[$key];
            }
        }

        return null;
    }
}
