<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Login admin untuk REST API (token Laravel Sanctum).
 * Token dipakai di header: Authorization: Bearer <token>
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'perangkat' => ['nullable', 'string', 'max:60'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
        ], ['email' => 'Email', 'password' => 'Password']);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $expires = now()->addDays(7);
        $token = $user->createToken($data['perangkat'] ?? 'api', ['*'], $expires);

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expires->toIso8601String(),
            'user' => ['id' => $user->id, 'nama' => $user->name, 'email' => $user->email],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->loadCount(['faqs', 'anggotaTim']);

        return response()->json(['data' => [
            'id' => $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'jumlah_faq_dibuat' => $user->faqs_count,
            'jumlah_anggota_tim_dibuat' => $user->anggota_tim_count,
        ]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil. Token sudah tidak berlaku.']);
    }
}
