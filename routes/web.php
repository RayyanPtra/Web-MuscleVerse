<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/guidebook', 'guidebook')->name('guidebook');

// Leaderboard (data dari API game, publik)
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->middleware('throttle:60,1')->name('leaderboard');
Route::get('/leaderboard/room/{code}', [LeaderboardController::class, 'room'])
    ->where('code', LeaderboardController::ROOM_CODE)->middleware('throttle:30,1')->name('leaderboard.room');

// Masuk & daftar (akun disimpan di API Muscle Verse)
Route::middleware('player.guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
});

Route::middleware('player')->group(function () {
    Route::get('/akun', [AccountController::class, 'show'])->name('akun');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
});

// Panel admin (akun admin disimpan di database website, terpisah dari akun pemain)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('/masuk', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('/keluar', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::resource('faq', Admin\FaqController::class)->except('show');
        Route::resource('kategori', Admin\KategoriFaqController::class)->except('show');
        Route::resource('tim', Admin\TeamMemberController::class)->except('show')->parameters(['tim' => 'member']);

        // Isi kartu (di server API). Hanya daftar & ubah: kartu fisik tidak bisa ditambah/dihapus dari web.
        Route::controller(Admin\CardController::class)->prefix('kartu')->name('kartu.')->whereNumber('id')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'edit')->name('edit');
            Route::put('/{id}', 'update')->middleware('throttle:30,1')->name('update');
            Route::delete('/{id}/halaman/{n}', 'destroyPage')->whereNumber('n')->middleware('throttle:30,1')->name('halaman.destroy');
            Route::delete('/{id}/isi', 'clearContent')->middleware('throttle:30,1')->name('isi.destroy');
        });

        // Akun pemain (disimpan di server API, diteruskan lewat endpoint /api/admin/players)
        Route::controller(Admin\PlayerController::class)->prefix('pemain')->name('pemain.')->whereNumber('id')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'edit')->name('edit');
            Route::put('/{id}', 'update')->middleware('throttle:20,1')->name('update');
            Route::put('/{id}/password', 'password')->middleware('throttle:20,1')->name('password');
            Route::delete('/{id}', 'destroy')->middleware('throttle:20,1')->name('destroy');
        });
    });
});
