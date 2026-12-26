<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Penghubung ke API akun pemain Muscle Verse.
 * Alamat API diatur di .env (MUSCLEVERSE_API_URL).
 */
class MuscleVerseApi
{
    public function login(string $username, string $password): ApiResult
    {
        return $this->post('auth/login', [
            'username' => $username,
            'password' => $password,
        ]);
    }

    public function register(string $username, string $displayName, string $password): ApiResult
    {
        return $this->post('auth/register', [
            'username' => $username,
            'display_name' => $displayName,
            'password' => $password,
        ]);
    }

    /**
     * Beri tahu API bahwa token tidak dipakai lagi. Kegagalan diabaikan,
     * karena sesi di website tetap dihapus.
     */
    public function logout(?string $token): void
    {
        if (! $token) {
            return;
        }

        try {
            $this->client()->timeout(5)->withToken($token)->post('auth/logout');
        } catch (\Throwable) {
            // abaikan
        }
    }

    /** Endpoint progres pemain (semua butuh token). Kunci = nama bagian di halaman Akun. */
    public const PROGRESS_ENDPOINTS = [
        'me' => 'me',
        'rooms' => 'rooms/active',
        'levels' => 'levels',
        'library' => 'library',
    ];

    /**
     * Ambil semua data progres pemain sekaligus (paralel).
     *
     * @return array<string, array{ok: bool, status: int, json: array}>
     */
    public function playerProgress(string $token): array
    {
        $base = rtrim(config('services.muscleverse_api.url'), '/').'/';

        $responses = Http::pool(fn (Pool $pool) => collect(self::PROGRESS_ENDPOINTS)
            ->map(fn (string $path, string $key) => $pool->as($key)
                ->baseUrl($base)
                ->withHeaders($this->hostHeader())
                ->acceptJson()
                ->withToken($token)
                ->timeout(8)
                ->get($path))
            ->all());

        $out = [];
        foreach (array_keys(self::PROGRESS_ENDPOINTS) as $key) {
            $response = $responses[$key] ?? null;
            if ($response instanceof Response) {
                $json = $response->json();
                $out[$key] = ['ok' => $response->successful(), 'status' => $response->status(), 'json' => is_array($json) ? $json : []];
            } else {
                // Koneksi gagal / timeout
                $out[$key] = ['ok' => false, 'status' => 0, 'json' => []];
            }
        }

        return $out;
    }

    /** Lama hasil leaderboard disimpan di cache website (detik). API membatasi 60 request/menit per IP. */
    public const LEADERBOARD_CACHE_SECONDS = 20;

    /**
     * Leaderboard global (publik, tanpa token).
     *
     * @return array{ok: bool, status: int, json: array, message: string}
     */
    public function leaderboard(int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));

        return $this->cachedGet('leaderboard', ['limit' => $limit], 'leaderboard:global:'.$limit);
    }

    /**
     * Leaderboard satu room berdasarkan kode room (mis. MV-4847).
     *
     * @return array{ok: bool, status: int, json: array, message: string}
     */
    public function roomLeaderboard(string $code): array
    {
        $code = strtoupper(trim($code));

        return $this->cachedGet('leaderboard/rooms/'.rawurlencode($code), [], 'leaderboard:room:'.$code);
    }

    /** GET publik dengan cache singkat. Hanya hasil berhasil atau 404 yang disimpan. */
    private function cachedGet(string $path, array $query, string $cacheKey): array
    {
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $result = $this->publicGet($path, $query);
        if ($result['ok'] || $result['status'] === 404) {
            Cache::put($cacheKey, $result, now()->addSeconds(self::LEADERBOARD_CACHE_SECONDS));
        }

        return $result;
    }

    private function publicGet(string $path, array $query): array
    {
        try {
            $response = $this->client()->timeout(8)->get($path, $query);
        } catch (ConnectionException $e) {
            Log::warning('API Muscle Verse tidak dapat dihubungi', ['path' => $path, 'error' => $e->getMessage()]);

            return ['ok' => false, 'status' => 0, 'json' => [], 'message' => 'Server Muscle Verse tidak dapat dihubungi. Coba muat ulang beberapa saat lagi.'];
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'json' => $json, 'message' => ''];
        }

        $message = match (true) {
            $response->status() === 429 => 'Server Muscle Verse sedang sibuk. Coba lagi sebentar lagi.',
            $response->serverError() => 'Server Muscle Verse sedang bermasalah (kode '.$response->status().'). Coba beberapa saat lagi.',
            default => (string) ($json['message'] ?? 'Permintaan ditolak server (kode '.$response->status().').'),
        };

        if ($response->serverError()) {
            Log::warning('API Muscle Verse error', ['path' => $path, 'status' => $response->status()]);
        }

        // Respons API bisa berisi stack trace (APP_DEBUG server API), jadi hanya pesan yang disimpan.
        return ['ok' => false, 'status' => $response->status(), 'json' => [], 'message' => $message];
    }

    private function post(string $path, array $payload): ApiResult
    {
        try {
            $response = $this->client()->post($path, $payload);
        } catch (ConnectionException $e) {
            Log::warning('API Muscle Verse tidak dapat dihubungi', ['path' => $path, 'error' => $e->getMessage()]);

            return ApiResult::failed(0, 'Server Muscle Verse tidak dapat dihubungi. Periksa koneksi internet lalu coba lagi.');
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if ($response->successful()) {
            return ApiResult::fromSuccess($response->status(), $json);
        }

        if ($response->serverError()) {
            Log::warning('API Muscle Verse error', ['path' => $path, 'status' => $response->status()]);

            return ApiResult::failed($response->status(), 'Server Muscle Verse sedang bermasalah (kode '.$response->status().'). Coba beberapa saat lagi.');
        }

        $errors = is_array($json['errors'] ?? null) ? $json['errors'] : [];

        return ApiResult::failed(
            $response->status(),
            (string) ($json['message'] ?? 'Permintaan ditolak server (kode '.$response->status().').'),
            $errors,
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.muscleverse_api.url'), '/').'/')
            ->withHeaders($this->hostHeader())
            ->acceptJson()
            ->asJson()
            ->timeout(config('services.muscleverse_api.timeout', 10));
    }

    /** Header Host bila website memanggil API lewat http://127.0.0.1 di VPS (MUSCLEVERSE_API_HOST). */
    private function hostHeader(): array
    {
        $host = config('services.muscleverse_api.host');

        return filled($host) ? ['Host' => (string) $host] : [];
    }
}
