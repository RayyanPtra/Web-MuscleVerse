<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API website Muscle Verse  (awalan otomatis: /api)
|--------------------------------------------------------------------------
| Semua respons berformat JSON.
| - Baca (GET)            : publik
| - Tambah/ubah/hapus     : wajib token admin → POST /api/login
|   Header: Authorization: Bearer <token>
*/

Route::get('/', fn () => response()->json([
    'nama' => 'Muscle Verse Website API',
    'versi' => '1.0',
    'endpoint' => [
        'POST /api/login' => 'Login admin, mendapat token (email, password)',
        'GET /api/me' => 'Profil admin pemilik token [token]',
        'POST /api/logout' => 'Mencabut token [token]',
        'GET /api/faq' => 'Daftar FAQ (?kategori=, ?cari=, ?per_page=)',
        'GET /api/faq/{id}' => 'Detail FAQ',
        'POST /api/faq' => 'Tambah FAQ [token]',
        'PUT|PATCH /api/faq/{id}' => 'Ubah FAQ [token]',
        'DELETE /api/faq/{id}' => 'Hapus FAQ [token]',
        'GET /api/kategori-faq' => 'Daftar kategori + jumlah FAQ',
        'GET /api/kategori-faq/{id}' => 'Detail kategori + daftar FAQ-nya',
        'POST|PUT|PATCH|DELETE /api/kategori-faq[/{id}]' => 'Kelola kategori [token]',
        'GET /api/tim' => 'Daftar anggota tim',
        'GET /api/tim/{id}' => 'Detail anggota tim',
        'POST|PUT|PATCH|DELETE /api/tim[/{id}]' => 'Kelola anggota tim [token]',
    ],
]))->name('api.index');

Route::post('/login', [Api\AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');

// Publik: hanya baca
Route::middleware('throttle:60,1')->name('api.')->group(function () {
    Route::apiResource('faq', Api\FaqController::class)->only(['index', 'show']);
    Route::apiResource('kategori-faq', Api\KategoriFaqController::class)->only(['index', 'show'])->parameters(['kategori-faq' => 'kategori']);
    Route::apiResource('tim', Api\TeamMemberController::class)->only(['index', 'show'])->parameters(['tim' => 'member']);
});

// Admin: wajib token Sanctum
Route::middleware(['auth:sanctum', 'throttle:60,1'])->name('api.')->group(function () {
    Route::get('/me', [Api\AuthController::class, 'me'])->name('me');
    Route::post('/logout', [Api\AuthController::class, 'logout'])->name('logout');

    Route::apiResource('faq', Api\FaqController::class)->except(['index', 'show']);
    Route::apiResource('kategori-faq', Api\KategoriFaqController::class)->except(['index', 'show'])->parameters(['kategori-faq' => 'kategori']);
    Route::apiResource('tim', Api\TeamMemberController::class)->except(['index', 'show'])->parameters(['tim' => 'member']);
});
