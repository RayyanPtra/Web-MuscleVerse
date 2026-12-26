<?php

/*
|--------------------------------------------------------------------------
| Endpoint admin pengelolaan akun pemain
|--------------------------------------------------------------------------
| Salin isi file ini ke bagian bawah routes/api.php (tanpa baris "<?php"
| bila routes/api.php sudah punya), atau simpan sebagai routes/api-admin.php
| lalu tambahkan di routes/api.php:   require __DIR__.'/api-admin.php';
|
| Hasilnya (prefix /api otomatis dari Laravel):
|   GET    /api/admin/players               daftar + pencarian (?cari=)
|   GET    /api/admin/players/{id}          detail satu pemain
|   PUT    /api/admin/players/{id}          ubah username / display_name
|   PUT    /api/admin/players/{id}/password reset password
|   DELETE /api/admin/players/{id}          hapus akun
*/

use App\Http\Controllers\Api\Admin\PlayerController;
use App\Http\Middleware\EnsureAdminApiKey;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->middleware([EnsureAdminApiKey::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('players', [PlayerController::class, 'index']);
        Route::get('players/{id}', [PlayerController::class, 'show'])->whereNumber('id');
        Route::put('players/{id}', [PlayerController::class, 'update'])->whereNumber('id');
        Route::put('players/{id}/password', [PlayerController::class, 'resetPassword'])->whereNumber('id');
        Route::delete('players/{id}', [PlayerController::class, 'destroy'])->whereNumber('id');
    });
