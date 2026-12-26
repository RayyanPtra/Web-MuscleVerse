# Admin API: kelola akun pemain

Paket ini menambahkan 5 endpoint ke API Muscle Verse. Endpoint ini dipakai **panel admin website** untuk melihat, mengubah, mereset password, dan menghapus akun pemain.

| Method | Endpoint | Fungsi | Body (JSON) |
|---|---|---|---|
| GET | `/api/admin/players?cari=rani&page=1` | Daftar pemain, 20 per halaman, dengan pencarian | – |
| GET | `/api/admin/players/{id}` | Detail satu pemain | – |
| PUT | `/api/admin/players/{id}` | Ubah username dan/atau nama tampilan | `{"username": "rani_p", "display_name": "Rani Putri"}` (boleh salah satu) |
| PUT | `/api/admin/players/{id}/password` | Reset password. Semua token pemain ikut dicabut, jadi pemain harus login ulang | `{"password": "baru123", "password_confirmation": "baru123"}` |
| DELETE | `/api/admin/players/{id}` | Hapus akun | – |

Semua endpoint **wajib** memakai header `X-Admin-Key: <kunci rahasia>`. Tanpa kunci yang benar, API membalas `401`. Kalau kunci belum diatur di server, semua permintaan ditolak dengan `503`.

Format jawaban mengikuti endpoint yang sudah ada:
- Error validasi → `422` dengan `{"message": ..., "errors": {...}}`
- Pemain tidak ada → `404`
- Password dan token **tidak pernah** ikut dikirim di jawaban.

---

## Cara pasang (± 10 menit)

### 1. Salin file

Salin file-file ini ke folder yang sama di proyek API:

```
app/Http/Middleware/EnsureAdminApiKey.php
app/Http/Controllers/Api/Admin/PlayerController.php
routes/api-admin.php
tests/Feature/AdminPlayerApiTest.php
```

### 2. Daftarkan route

Tambahkan baris ini di bagian bawah `routes/api.php`:

```php
require __DIR__.'/api-admin.php';
```

### 3. Tambahkan pengaturan kunci

Di `config/services.php`, tambahkan di dalam array `return [ ... ]`:

```php
'admin_api' => [
    'key' => env('ADMIN_API_KEY'),
],
```

Buat kunci acak:

```
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Tempel hasilnya ke `.env` server API:

```
ADMIN_API_KEY=hasil_kunci_acak_tadi
```

Berikan kunci yang **sama** ke pengurus website untuk dimasukkan ke `.env` website. Kunci ini jangan di-commit ke Git, dan jangan dikirim di grup chat yang ramai.

Setelah `.env` diubah, jalankan `php artisan config:clear` (atau `php artisan config:cache` kalau server memakai cache config).

### 4. Cek kecocokan dengan proyek API

Kode ini memakai beberapa anggapan. Sesuaikan kalau ada yang berbeda di proyek kalian:

| Anggapan | Kalau berbeda, ubah di |
|---|---|
| Akun pemain memakai model `App\Models\User` | konstanta `MODEL` di `PlayerController.php` |
| Kolomnya `username`, `display_name`, `password` | method `present()`, `index()`, `update()` |
| Password minimal 6 karakter (sama dengan register) | konstanta `PASSWORD_MIN` |
| Token login memakai Laravel Sanctum | tidak perlu diubah: kalau tidak memakai Sanctum, bagian cabut token otomatis dilewati |

**Penting soal hapus akun:** data lain milik pemain (room, kartu yang sudah dibuka, dan sebagainya) hanya ikut terhapus kalau foreign key di migration memakai `->cascadeOnDelete()` (atau `onDelete('cascade')`). Kalau tidak, ada dua kemungkinan: penghapusan gagal karena data masih terhubung, atau data yatim tertinggal. Cek migration kalian. Kalau belum cascade, hapus data terkait secara manual di method `destroy()` (sudah ada komentar penandanya).

### 5. Uji

```
php artisan test --filter=AdminPlayerApiTest
```

Kalau 5 tes lulus, endpoint siap dipakai. Paket ini sudah dicoba di proyek Laravel 12 dengan tabel `users` yang memiliki kolom `username` dan `display_name`.

Coba juga lewat terminal di server:

```
curl -H "X-Admin-Key: KUNCI" -H "Accept: application/json" https://ALAMAT-API/api/admin/players
```

---

## Catatan keamanan

- Kunci admin memberi akses penuh ke semua akun pemain. Perlakukan seperti password database.
- Gunakan **HTTPS** untuk alamat API kalau memungkinkan. Lewat HTTP biasa, kunci ini terkirim tanpa enkripsi. Kalau website dan API ada di server yang sama, website juga bisa memanggil API lewat `http://127.0.0.1` supaya kunci tidak lewat internet.
- Endpoint dibatasi 60 permintaan per menit.
- Setiap perubahan dicatat di `storage/logs/laravel.log` (id pemain dan jenis perubahan, tanpa password).
- Kalau kunci bocor, ganti `ADMIN_API_KEY` di kedua `.env` lalu jalankan `php artisan config:clear`.
