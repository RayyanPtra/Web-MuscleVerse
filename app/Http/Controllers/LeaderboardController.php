<?php

namespace App\Http\Controllers;

use App\Services\MuscleVerseApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Leaderboard publik. Data diambil dari API game (GET /leaderboard dan
 * /leaderboard/rooms/{kode}) lewat server website, jadi tidak terkena masalah
 * mixed content walau website memakai https, dan hasilnya di-cache singkat.
 */
class LeaderboardController extends Controller
{
    /** Format kode room yang diterima, mis. MV-4847. */
    public const ROOM_CODE = '[A-Za-z0-9-]{3,20}';

    private const ROOM_STATUS = [
        'menunggu' => ['label' => 'Menunggu dimulai', 'tone' => 'warn'],
        'berjalan' => ['label' => 'Sedang berjalan', 'tone' => 'info'],
        'selesai' => ['label' => 'Selesai', 'tone' => 'ok'],
        'kedaluwarsa' => ['label' => 'Kedaluwarsa', 'tone' => 'muted'],
    ];

    private const PLAYER_STATUS = [
        'aktif' => 'Bermain',
        'keluar' => 'Sedang keluar',
        'selesai' => 'Selesai',
    ];

    private const POINT_LABELS = [
        'juara_1' => 'Juara 1 di sebuah room',
        'juara_2' => 'Juara 2',
        'juara_3' => 'Juara 3',
        'selesai' => 'Selesai di urutan 4 dan seterusnya',
        'menang_battle' => 'Menang battle (per kemenangan)',
    ];

    public function index(Request $request, MuscleVerseApi $api): View
    {
        $global = $this->presentGlobal($api->leaderboard(50));

        $code = strtoupper(trim((string) $request->query('room', '')));
        $room = null;
        if ($code !== '') {
            $room = preg_match('/^'.self::ROOM_CODE.'$/', $code)
                ? $this->presentRoom($api->roomLeaderboard($code), $code)
                : ['ok' => false, 'code' => $code, 'message' => 'Kode room hanya boleh berisi huruf, angka, dan tanda minus, misalnya MV-4847.'];
        }

        return view('leaderboard', compact('global', 'room', 'code'));
    }

    /** Dipanggil JavaScript untuk memuat ulang hasil room setiap 30 detik. */
    public function room(string $code, MuscleVerseApi $api): JsonResponse
    {
        $room = $this->presentRoom($api->roomLeaderboard($code), strtoupper($code));

        return response()->json([
            'live' => $room['live'] ?? false,
            'html' => view('leaderboard._room', ['room' => $room])->render(),
        ]);
    }

    private function presentGlobal(array $result): array
    {
        if (! $result['ok']) {
            return ['ok' => false, 'message' => $result['message']];
        }

        $json = $result['json'];
        $rules = [];
        foreach ((array) ($json['aturan_poin'] ?? []) as $key => $value) {
            $rules[] = ['label' => self::POINT_LABELS[$key] ?? ucfirst(str_replace('_', ' ', (string) $key)), 'poin' => (int) $value];
        }

        $players = collect($json['pemain'] ?? [])
            ->filter(fn ($p) => is_array($p))
            ->map(fn (array $p) => [
                'peringkat' => (int) ($p['peringkat'] ?? 0),
                'nama' => (string) ($p['nama'] ?? 'Pemain'),
                'poin' => (int) ($p['poin'] ?? 0),
                'juara_1' => (int) ($p['juara_1'] ?? 0),
                'juara_2' => (int) ($p['juara_2'] ?? 0),
                'juara_3' => (int) ($p['juara_3'] ?? 0),
                'selesai' => (int) ($p['selesai'] ?? 0),
                'dimainkan' => (int) ($p['dimainkan'] ?? 0),
                'menang_battle' => (int) ($p['menang_battle'] ?? 0),
                'jawaban_benar' => (int) ($p['jawaban_benar'] ?? 0),
            ])
            ->values()
            ->all();

        return [
            'ok' => true,
            'players' => $players,
            'total' => (int) ($json['total_pemain'] ?? count($players)),
            'rules' => $rules,
            'min_players' => (int) ($json['min_pemain_per_room'] ?? 2),
            'updated' => $this->wib($json['diperbarui'] ?? null),
        ];
    }

    private function presentRoom(array $result, string $code): array
    {
        if (! $result['ok']) {
            return ['ok' => false, 'code' => $code, 'message' => $result['message']];
        }

        $json = $result['json'];
        $info = (array) ($json['room'] ?? []);
        $status = (string) ($info['status'] ?? '');

        $players = collect($json['pemain'] ?? [])
            ->filter(fn ($p) => is_array($p))
            ->map(fn (array $p) => [
                'peringkat' => (int) ($p['peringkat'] ?? 0),
                'nama' => (string) ($p['nama'] ?? 'Pemain'),
                'status' => self::PLAYER_STATUS[$p['status'] ?? ''] ?? (string) ($p['status'] ?? '-'),
                'level' => (int) ($p['level'] ?? 0),
                'level_terakhir' => (int) ($p['level_terakhir'] ?? 3),
                'selesai' => (bool) ($p['selesai'] ?? false),
                'urutan_selesai' => isset($p['urutan_selesai']) ? (int) $p['urutan_selesai'] : null,
                'selesai_at' => $this->wib($p['selesai_at'] ?? null),
                'progres' => max(0, min(100, (int) ($p['progres_gerbang_persen'] ?? 0))),
                'jawaban_benar' => (int) ($p['jawaban_benar'] ?? 0),
                'menang_battle' => (int) ($p['menang_battle'] ?? 0),
            ])
            ->values()
            ->all();

        return [
            'ok' => true,
            'code' => (string) ($info['kode'] ?? $code),
            'status' => self::ROOM_STATUS[$status] ?? ['label' => $status ?: '-', 'tone' => 'muted'],
            // Muat ulang otomatis selama permainan belum selesai
            'live' => in_array($status, ['menunggu', 'berjalan'], true),
            'jumlah_pemain' => (int) ($info['jumlah_pemain'] ?? count($players)),
            'players' => $players,
            'updated' => $this->wib($json['diperbarui'] ?? null),
        ];
    }

    /** Waktu dari server (UTC, ISO 8601) → teks WIB. */
    private function wib(mixed $iso): ?string
    {
        if (! is_string($iso) || $iso === '') {
            return null;
        }

        try {
            return Carbon::parse($iso)->setTimezone('Asia/Jakarta')->format('d/m/Y H.i').' WIB';
        } catch (\Throwable) {
            return null;
        }
    }
}
