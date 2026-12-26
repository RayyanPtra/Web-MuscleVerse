<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Membuat / mengganti password akun admin panel.
| Contoh: php artisan admin:buat admin@muscleverse.id --nama="Admin Kelompok 4"
| Password ditanyakan tersembunyi (tidak tersimpan di riwayat terminal).
*/
Artisan::command('admin:buat {email} {--nama=Admin}', function (string $email) {
    $password = $this->secret('Password admin (min. 8 karakter)');
    $confirm = $this->secret('Ulangi password');

    $v = Validator::make(
        ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
        ['email' => ['required', 'email'], 'password' => ['required', 'string', 'min:8', 'confirmed']],
    );
    if ($v->fails()) {
        foreach ($v->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = User::updateOrCreate(['email' => $email], ['name' => $this->option('nama'), 'password' => $password]);
    $this->info(($user->wasRecentlyCreated ? 'Akun admin dibuat: ' : 'Password admin diperbarui: ').$email);
    $this->line('Masuk di: '.url('/admin/masuk'));

    return 0;
})->purpose('Buat akun admin panel atau ganti passwordnya');
