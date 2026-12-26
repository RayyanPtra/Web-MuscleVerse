<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Pemanggil endpoint admin API Muscle Verse (/api/admin/players...).
 * Kunci X-Admin-Key hanya dipakai di sini (sisi server), tidak pernah dikirim ke browser.
 *
 * Setiap method mengembalikan:
 *   ['ok' => bool, 'status' => int, 'json' => array, 'message' => string, 'errors' => array]
 * status 0 = server tidak bisa dihubungi, -1 = kunci admin belum diatur di .env website.
 */
class MuscleVerseAdminApi
{
    public function configured(): bool
    {
        return filled(config('services.muscleverse_api.admin_key'));
    }

    public function players(?string $search = null, int $page = 1): array
    {
        return $this->send('get', 'admin/players', array_filter(['cari' => $search, 'page' => $page > 1 ? $page : null]));
    }

    public function player(int $id): array
    {
        return $this->send('get', "admin/players/{$id}");
    }

    public function update(int $id, array $data): array
    {
        return $this->send('put', "admin/players/{$id}", $data);
    }

    public function resetPassword(int $id, string $password, string $confirmation): array
    {
        return $this->send('put', "admin/players/{$id}/password", [
            'password' => $password,
            'password_confirmation' => $confirmation,
        ]);
    }

    public function delete(int $id): array
    {
        return $this->send('delete', "admin/players/{$id}");
    }

    // ----- Kartu (hanya daftar, detail, ubah; kartu tidak bisa ditambah/dihapus) -----

    /** @param array{cari?: string, tipe?: string, level?: int, aktif?: int, page?: int} $filters */
    public function cards(array $filters = []): array
    {
        return $this->send('get', 'admin/cards', array_filter($filters, fn ($v) => $v !== null && $v !== ''));
    }

    /** Detail kartu dengan isi LENGKAP (di daftar isi hanya cuplikan 120 karakter). */
    public function card(int $id): array
    {
        return $this->send('get', "admin/cards/{$id}");
    }

    /** @param array{judul?: string, konten?: ?string, aktif?: bool} $data hanya kolom yang berubah */
    public function updateCard(int $id, array $data): array
    {
        return $this->send('put', "admin/cards/{$id}", $data);
    }

    // ------------------------------------------------------------------

    private function send(string $method, string $path, array $data = []): array
    {
        if (! $this->configured()) {
            return $this->result(false, -1, [], 'Kunci admin API belum diatur. Isi MUSCLEVERSE_ADMIN_KEY di file .env website.');
        }

        try {
            $res = $this->client()->{$method}($path, $data);
        } catch (ConnectionException) {
            return $this->result(false, 0, [], 'Server Muscle Verse tidak dapat dihubungi. Coba lagi sebentar.');
        }

        $json = (array) ($res->json() ?? []);
        $message = match (true) {
            $res->successful() => (string) ($json['message'] ?? ''),
            $res->status() === 401 => 'Kunci admin API ditolak server. Periksa MUSCLEVERSE_ADMIN_KEY di .env website.',
            $res->status() === 404 => 'Pemain tidak ditemukan. Mungkin sudah dihapus.',
            $res->status() === 429 => 'Terlalu banyak permintaan ke server. Tunggu sebentar lalu coba lagi.',
            $res->status() === 503 => 'Admin API belum dikonfigurasi di server. Hubungi pengurus API.',
            $res->serverError() => 'Server Muscle Verse sedang bermasalah (kode '.$res->status().').',
            default => (string) ($json['message'] ?? 'Permintaan gagal (kode '.$res->status().').'),
        };

        return $this->result($res->successful(), $res->status(), $json, $message, (array) ($json['errors'] ?? []));
    }

    private function client(): PendingRequest
    {
        $headers = ['X-Admin-Key' => (string) config('services.muscleverse_api.admin_key')];
        // Di VPS: URL = http://127.0.0.1/api dan header Host = domain API (lihat .env MUSCLEVERSE_API_HOST)
        if (filled(config('services.muscleverse_api.host'))) {
            $headers['Host'] = (string) config('services.muscleverse_api.host');
        }

        return Http::baseUrl(rtrim((string) config('services.muscleverse_api.url'), '/').'/')
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.muscleverse_api.timeout', 10));
    }

    private function result(bool $ok, int $status, array $json, string $message, array $errors = []): array
    {
        return compact('ok', 'status', 'json', 'message', 'errors');
    }
}
