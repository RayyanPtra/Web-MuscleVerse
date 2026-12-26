<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Melindungi endpoint /api/admin/* dengan kunci rahasia di header "X-Admin-Key".
 * Kunci yang sama disimpan di .env server API (ADMIN_API_KEY) dan di .env website.
 * Bila kunci belum diatur, semua permintaan ditolak (aman secara default).
 */
class EnsureAdminApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.admin_api.key');

        if ($expected === '') {
            return response()->json(['message' => 'Admin API belum dikonfigurasi di server.'], 503);
        }

        $given = (string) $request->header('X-Admin-Key', '');

        if ($given === '' || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Kunci admin tidak valid.'], 401);
        }

        return $next($request);
    }
}
