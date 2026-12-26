<?php

namespace App\Services;

use Illuminate\Support\Arr;

/**
 * Hasil satu panggilan ke API Muscle Verse.
 */
class ApiResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly int $status,
        public readonly string $message = '',
        /** @var array<string, array<int, string>> */
        public readonly array $errors = [],
        public readonly ?string $token = null,
        /** @var array<string, mixed>|null */
        public readonly ?array $user = null,
    ) {}

    public static function fromSuccess(int $status, array $json): self
    {
        return new self(
            ok: true,
            status: $status,
            message: (string) ($json['message'] ?? ''),
            token: self::findToken($json),
            user: self::findUser($json),
        );
    }

    public static function failed(int $status, string $message, array $errors = []): self
    {
        return new self(ok: false, status: $status, message: $message, errors: $errors);
    }

    /**
     * Cari token di beberapa bentuk respons yang umum dipakai API Laravel.
     */
    private static function findToken(array $json): ?string
    {
        foreach (['token', 'access_token', 'data.token', 'data.access_token', 'data.auth.token', 'auth.token'] as $key) {
            $value = Arr::get($json, $key);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Cari data pengguna: { user: {...} }, { data: { user: {...} } }, atau { data: {...} }.
     */
    private static function findUser(array $json): ?array
    {
        foreach (['user', 'data.user', 'player', 'data.player'] as $key) {
            $value = Arr::get($json, $key);
            if (is_array($value)) {
                return $value;
            }
        }

        $data = $json['data'] ?? null;
        if (is_array($data) && (isset($data['username']) || isset($data['display_name']))) {
            return $data;
        }

        return null;
    }
}
