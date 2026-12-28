# Muscle Verse — Website Produk

Website promosi dan pendamping **Muscle Verse**, boardgame edukasi fisiologi otot dengan Augmented Reality (Kelompok 4, PWI2).

Dibangun dengan **Laravel 12** (PHP 8.2), Blade, Eloquent, dan Laravel Sanctum.

Penjelasan cara kerja tiap bagian, peta folder, dan contoh tanya-jawab ada di [docs/PANDUAN-TIM.md](docs/PANDUAN-TIM.md).

| | |
|---|---|
| Website online | https://kelompok4.pwi2.my.id/website/ |
| Kode sumber | https://github.com/RayyanPtra/Web-MuscleVerse (repo **publik**) |

> Karena repo ini publik, siapa pun bisa membaca isinya. **Jangan pernah meng-commit `.env`, password, token, atau kunci admin API.** `.env` sudah dikecualikan di `.gitignore`; cukup isi nilainya di laptop atau server masing-masing.

## Fitur

| Bagian | Isi |
|---|---|
| Beranda | Penjelasan game, cara bermain, jenis kartu, level, penampil model 3D (three.js), mockup aplikasi, FAQ per kategori, tim |
| Guidebook | Aturan lengkap, bisa dicetak/disimpan PDF |
| Akun pemain | Masuk/daftar memakai akun aplikasi; menampilkan pustaka kartu, room aktif, dan syarat level (data dari API game) |
| Leaderboard | Peringkat global pemain dan hasil per room (data dari API game) |
| Panel admin `/admin` | CRUD FAQ, kategori FAQ, anggota tim; ubah/hapus akun pemain dan isi kartu (lewat API game) |
| REST API `/api` | CRUD FAQ, kategori FAQ, dan tim dalam format JSON, dengan validasi dan token Sanctum |

## Arsitektur (MVC)

- **Model**: `app/Models` (`Faq`, `KategoriFaq`, `TeamMember`, `User`)
- **View**: `resources/views` (Blade)
- **Controller**: `app/Http/Controllers` (web), `Admin/` (panel admin), `Api/` (REST API)
- **Validasi**: `app/Http/Requests`, dipakai bersama oleh panel admin dan REST API
- **Format JSON**: `app/Http/Resources`

## Database & relasi tabel

```
users ──< faqs >── kategori_faq
  │
  └──< team_members
```

| Relasi | Jenis | Kode |
|---|---|---|
| Kategori → FAQ | one-to-many | `KategoriFaq::faqs()` / `Faq::kategori()` |
| Admin (User) → FAQ yang dibuat | one-to-many | `User::faqs()` / `Faq::pembuat()` |
| Admin (User) → anggota tim yang dibuat | one-to-many | `User::anggotaTim()` / `TeamMember::pembuat()` |

Foreign key memakai `nullOnDelete`: kalau kategori atau admin dihapus, FAQ dan anggota tim **tidak** ikut terhapus.

Data pemain (akun, room, progres, kartu) disimpan di database **API game** milik tim di VPS dan diakses lewat HTTP (`app/Services`).

## Menjalankan di komputer sendiri

### Yang perlu terpasang dulu

- **PHP 8.2 atau lebih baru** (XAMPP versi baru sudah cukup). Cek dengan `php -v`.
- **Composer**. Cek dengan `composer -V`.
- **Git**, untuk clone repo ini.

Website ini memakai **SQLite** (satu file), jadi **tidak perlu menyalakan MySQL** atau membuat database di phpMyAdmin.

### Ambil kode

Repo ini publik, jadi bisa di-clone tanpa login atau token:

```bash
git clone https://github.com/RayyanPtra/Web-MuscleVerse.git
cd Web-MuscleVerse
```

Untuk ikut **mengirim perubahan** (`git push`), akun GitHub-mu harus diundang sebagai *collaborator* oleh pemilik repo.

### Langkah setelah clone

Jalankan dari dalam folder proyek, berurutan:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan admin:buat email@contoh.com --nama="Nama Admin"
php artisan serve
```

| Perintah | Fungsinya |
|---|---|
| `composer install` | Mengunduh library yang dibutuhkan (Laravel, Sanctum, dll.) ke folder `vendor/`. Folder ini tidak ada di GitHub karena besar, jadi tiap laptop mengunduh sendiri dari daftar di `composer.json` / `composer.lock`. Tetap wajib dijalankan walaupun program Composer sudah terpasang. |
| `cp .env.example .env` | Menyalin template pengaturan menjadi `.env`, file pengaturan milik laptopmu. `.env` tidak ada di GitHub karena bisa berisi rahasia. |
| `php artisan key:generate` | Mengisi `APP_KEY` di `.env` dengan kunci acak. Kunci ini mengamankan cookie dan session login. Cukup sekali; jangan diulang di web yang sudah dipakai (semua yang login akan keluar). |
| `touch database/database.sqlite` | Membuat file database kosong. |
| `php artisan migrate` | Membuat tabel (FAQ, kategori, tim, admin, session, token) dan mengisi contoh FAQ & kategori. |
| `php artisan admin:buat ...` | Membuat akun untuk login ke `/admin`. Ganti email dan nama; setelah itu kamu diminta mengetik password dua kali (tidak terlihat saat diketik). |
| `php artisan serve` | Menyalakan website. Biarkan terminal tetap terbuka; matikan dengan `Ctrl+C`. |

Setelah `php artisan serve` berjalan, buka **http://127.0.0.1:8000** di browser. Panel admin ada di **http://127.0.0.1:8000/admin**.

**Catatan untuk Windows (PowerShell):**

- `cp` tetap bisa dipakai, atau ganti dengan `copy .env.example .env`.
- `touch` tidak ada di PowerShell. Ganti dengan `New-Item database\database.sqlite`, atau lewati saja: saat `php artisan migrate` dijalankan, Laravel menawarkan untuk membuat file database, cukup jawab `yes`.

### Isi `.env`

Sebagian besar sudah terisi dari `.env.example`. Yang khusus Muscle Verse:

| Variabel | Isi | Kalau kosong |
|---|---|---|
| `MUSCLEVERSE_API_URL` | Alamat API game (sudah terisi) | Halaman akun pemain dan Leaderboard tidak bisa mengambil data |
| `MUSCLEVERSE_ADMIN_KEY` | Kunci admin API, minta lewat **chat pribadi** ke pemegang server | Menu admin **Kartu** dan **Pemain** tidak bisa dipakai; halaman lain tetap jalan |
| `MUSCLEVERSE_API_HOST` | Hanya diisi kalau `MUSCLEVERSE_API_URL` memakai IP langsung | Biarkan kosong |
| `MUSCLEVERSE_APK_URL` / `MUSCLEVERSE_APK_VERSI` | Link unduhan APK dan versinya (sudah terisi) | Tombol unduh tampil sebagai "Segera Hadir" |

Setelah mengubah `.env`, matikan lalu nyalakan lagi `php artisan serve` supaya terbaca.

> **Jangan pernah meng-commit `.env`** (sudah dikecualikan di `.gitignore`), terutama karena berisi `APP_KEY` dan `MUSCLEVERSE_ADMIN_KEY`.

**Database tiap laptop terpisah.** Akun admin, anggota tim, dan FAQ yang kamu tambahkan hanya ada di laptopmu, tidak muncul di laptop teman atau di server.

### Setelah `git pull`

Kalau ada perubahan dari teman, jalankan juga:

```bash
composer install      # bila composer.json / composer.lock berubah
php artisan migrate   # bila ada file baru di database/migrations
```

### Kalau ada error

| Pesan | Penyebab dan solusi |
|---|---|
| `vendor/autoload.php: Failed to open stream` | `composer install` belum dijalankan |
| `No application encryption key has been specified` | Jalankan `php artisan key:generate` |
| `Database file ... does not exist` | Buat file `database/database.sqlite`, lalu `php artisan migrate` |
| `no such table: ...` | Jalankan `php artisan migrate` |
| `could not find driver` | Aktifkan `extension=pdo_sqlite` dan `extension=sqlite3` di `php.ini` (XAMPP: `C:\xampp\php\php.ini`), lalu buka terminal baru |
| Admin Kartu / Pemain error | `MUSCLEVERSE_ADMIN_KEY` belum diisi atau salah |

### Tes otomatis

```bash
php artisan test
```

Semua tes memakai API tiruan, jadi aman dijalankan kapan saja: tidak ada data asli di server game yang berubah.

## Deploy ke server dosen

Alamat website: **https://kelompok4.pwi2.my.id/website/**

### Gambaran server

Akun `kelompok4` hanya punya **satu folder web**, yaitu `~/api/public`, dan folder itu dipakai **API game**. Website diletakkan di folder terpisah, lalu disambungkan ke alamat `/website`:

```
~/api/                   ← API game, JANGAN ditimpa
~/api/public/website     → jalan pintas (symlink) ke ~/web/public
~/api/public/index.php   → berisi penerus alamat /website/... (langkah 5)
~/web/                   ← website ini (database SQLite sendiri)
```

> ⚠️ **Aturan penting**
> - **Jangan pakai `deploy-github` untuk website.** Skrip itu bekerja di `~/api`. Pilihan 2 mengganti isi `~/api`, sehingga API game bisa mati.
> - Jangan menjalankan `php artisan migrate:fresh`, karena semua data website akan terhapus.
> - Pastikan berada di `~/web` sebelum menjalankan perintah `artisan`.
> - Jangan membagikan isi `.env`, password, atau kunci admin API.

### Masuk ke server

Lewat menu Terminal di Web Console dosen, atau SSH:

```bash
ssh kelompok4@202.10.47.91 -p 2222
```

### Pemasangan pertama

Lakukan sekali saja. Kalau `~/web` sudah ada, langsung ke bagian [Memperbarui website](#memperbarui-website).

**1. Cadangkan API game.**

```bash
(umask 077; tar -czf ~/cadangan-api-$(date +%Y%m%d-%H%M%S).tgz -C ~ api)
```

File cadangan ini berisi `.env` API, jadi jangan dibagikan. Isi database MySQL tidak ikut tercadangkan.

**2. Ambil kode ke `~/web`.**

```bash
git clone -b main https://github.com/RayyanPtra/Web-MuscleVerse.git ~/web
```

Repo ini publik, jadi server bisa mengambilnya tanpa token. Kalau suatu saat repo dibuat privat, perintah ini akan ditolak. Pakai [deploy key](#kalau-repo-dibuat-privat).

**3. Pasang library, pengaturan, dan database.**

```bash
cd ~/web
composer install --no-dev --optimize-autoloader
cp .env.example .env
chmod 600 .env
nano .env                 # isi sesuai tabel di bawah, simpan: Ctrl+O, Enter, Ctrl+X
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan admin:buat email@contoh.com --nama="Nama Admin"
```

| Variabel | Nilai di server |
|---|---|
| `APP_NAME` | `"Muscle Verse"` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (wajib, supaya detail error tidak tampil ke pengunjung) |
| `APP_URL` | `https://kelompok4.pwi2.my.id/website` |
| `LOG_LEVEL` | `warning` |
| `SESSION_PATH` | `/website` |
| `SESSION_COOKIE` | `muscleverse_web_session` (supaya tidak bentrok dengan API di domain yang sama) |
| `SESSION_SECURE_COOKIE` | `true` |
| `MUSCLEVERSE_API_URL` | `https://kelompok4.pwi2.my.id/api` (pakai **https** supaya data terkirim terenkripsi) |
| `MUSCLEVERSE_ADMIN_KEY` | Opsional. Diketik sendiri di server. Kalau kosong, menu admin **Kartu** dan **Pemain** tidak bisa dipakai |

Variabel yang belum ada di `.env` ditambahkan di baris baru.

**4. Buat jalan pintas `/website`.**

```bash
ln -s ~/web/public ~/api/public/website
readlink -f ~/api/public/website     # harus menampilkan /home/kelompok4/web/public
```

Setelah langkah ini baru beranda yang terbuka. Halaman lain masih 404, karena nginx menyerahkannya ke `index.php` milik API.

**5. Teruskan halaman dalam ke website.** Pilih **salah satu**.

**Cara A: aturan nginx (paling rapi, dikerjakan dosen / admin server).** File API tidak diubah. Minta dosen menambahkan ini di konfigurasi `kelompok4.pwi2.my.id`, lalu me-reload nginx:

```nginx
location /website/ {
    try_files $uri $uri/ /website/index.php?$query_string;
}
```

**Cara B: penerus di `index.php` API (yang dipakai sekarang).** Beri tahu tim backend dulu, karena file ini milik API game.

Cadangkan, lalu buka filenya:

```bash
cp -p ~/api/public/index.php ~/index-game-asli-$(date +%Y%m%d-%H%M%S).php
nano ~/api/public/index.php
```

Tambahkan kode ini **tepat di bawah baris `<?php`**. Jangan mengubah baris lain:

```php
// Teruskan alamat /website/... ke website Muscle Verse (~/web)
if (preg_match("#^/website(/|\?|$)#", $_SERVER["REQUEST_URI"] ?? "")) {
    $_SERVER["SCRIPT_NAME"] = $_SERVER["PHP_SELF"] = "/website/index.php";
    $_SERVER["SCRIPT_FILENAME"] = __DIR__."/website/index.php";
    require __DIR__."/website/index.php";
    return;
}
```

Langsung periksa API game:

```bash
php -l ~/api/public/index.php
curl -s https://kelompok4.pwi2.my.id/api/ping     # harus menampilkan "status":"ok"
```

Kalau API bermasalah, kembalikan file aslinya:

```bash
cp -p ~/index-game-asli-TANGGAL-JAM.php ~/api/public/index.php
```

Kalau nanti Cara A sudah dipasang dosen, hapus kode Cara B dari `index.php`.

**6. Simpan cache supaya cepat.**

```bash
cd ~/web
php artisan config:cache
php artisan view:cache
```

> **Jangan jalankan `php artisan route:cache` atau `php artisan optimize`.** Karena website berada di subfolder `/website`, cache route membuat beranda menjawab **405**. Kalau terlanjur, jalankan `cd ~/web && php artisan route:clear`.

### Memperbarui website

Jalankan setiap ada perubahan di GitHub. Perintah berhenti sendiri kalau ada langkah yang gagal.

```bash
(
set -e
cd ~/web
D=~/cadangan-web-$(date +%Y%m%d-%H%M%S).sqlite
cp database/database.sqlite "$D"
chmod 600 "$D"
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
echo "== SELESAI =="
)
```

`.env`, akun admin, dan isi database yang sudah ada tidak ditimpa. Jangan mengedit kode langsung di `~/web`. Ubah di laptop, push ke GitHub, lalu jalankan perintah di atas.

### Cek setelah deploy

```bash
for u in /website/ /website/guidebook /website/leaderboard /website/masuk /website/admin/masuk /api/ping; do
  curl -s -o /dev/null -m 20 -w "%{http_code}  $u\n" "https://kelompok4.pwi2.my.id$u"
done
```

Semuanya harus `200`. Setelah itu coba login di `/website/admin/masuk` dan **login di aplikasi HP** untuk memastikan game tetap berjalan.

### Untuk tim backend

Kalau API game diperbarui, dua hal di `~/api/public` ini harus tetap ada: jalan pintas `website` dan kode penerus di `index.php`. Kalau hilang, ulangi langkah 4 dan 5.

### Kalau repo dibuat privat

Pakai *deploy key*, yaitu kunci yang hanya bisa **membaca** repo ini. Jangan menaruh token GitHub di alamat repo, karena token itu tersimpan di `.git/config` dan riwayat terminal.

```bash
ssh-keygen -t ed25519 -f ~/.ssh/muscleverse_web -N "" -C "server-dosen-kelompok4"
cat >> ~/.ssh/config <<'SELESAI'
Host github-web
    HostName github.com
    User git
    IdentityFile ~/.ssh/muscleverse_web
    IdentitiesOnly yes
SELESAI
chmod 600 ~/.ssh/config
cat ~/.ssh/muscleverse_web.pub
```

Salin hasil `cat` ke GitHub: **Settings → Deploy keys → Add deploy key**, tanpa mencentang *Allow write access*. Lalu:

```bash
ssh -T github-web        # berhasil bila muncul "successfully authenticated"
git -C ~/web remote set-url origin git@github-web:RayyanPtra/Web-MuscleVerse.git
```

Untuk pemasangan pertama, pakai `git clone git@github-web:RayyanPtra/Web-MuscleVerse.git ~/web`. Kalau port 22 diblokir, ganti `HostName` menjadi `ssh.github.com` dan tambahkan baris `Port 443`.

### Kalau ada masalah

| Gejala | Penyebab dan solusi |
|---|---|
| Hanya beranda yang terbuka, halaman lain 404 | Langkah 5 belum dipasang, atau `index.php` API tertimpa saat API diperbarui |
| Beranda 405, halaman lain normal | Cache route aktif. Jalankan `cd ~/web && php artisan route:clear` |
| Semua alamat `/website` 404 | Jalan pintas hilang. Ulangi langkah 4 |
| API game mati setelah langkah 5 | Kembalikan `index.php` dari cadangan |
| Halaman error 500 | Lihat log: `tail -n 50 ~/web/storage/logs/laravel.log` (jangan dibagikan ke grup) |
| Error *Permission denied* di `storage` atau `database` | `chmod -R ug+rwX ~/web/storage ~/web/bootstrap/cache ~/web/database` |
| Perubahan `.env` tidak terbaca | `cd ~/web && php artisan config:cache` |
| Link mengarah ke alamat tanpa `/website` | Periksa `APP_URL`, lalu jalankan `config:cache` lagi |
| Login admin langsung keluar lagi | Periksa `SESSION_PATH` dan `SESSION_SECURE_COOKIE`, lalu jalankan `config:cache` lagi |
| `git pull` ditolak | Repo sudah privat (pasang deploy key), atau ada file yang diedit langsung di `~/web` (cek dengan `git status`) |
| Disk penuh | Cek dengan `quota -s`. Hapus cadangan lama hanya setelah dikonfirmasi pemiliknya |

## REST API

Basis URL: `/api`. Semua respons berformat JSON. Daftar endpoint juga bisa dilihat di `GET /api`.

### Autentikasi

Endpoint baca (GET) bersifat publik. Tambah/ubah/hapus wajib token admin:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Accept: application/json" \
  -d "email=admin@contoh.com" -d "password=rahasia"
# → { "token": "1|abc...", "token_type": "Bearer", "expires_at": "...", "user": {...} }
```

Kirim token di header `Authorization: Bearer <token>`. Token berlaku 7 hari dan bisa dicabut dengan `POST /api/logout`.

### Endpoint

| Metode | Endpoint | Keterangan | Token |
|---|---|---|---|
| POST | `/api/login` | Login admin, mendapat token | – |
| GET | `/api/me` | Profil admin pemilik token | ✔ |
| POST | `/api/logout` | Mencabut token | ✔ |
| GET | `/api/faq` | Daftar FAQ (`?kategori=`, `?cari=`, `?per_page=` 1–50) | – |
| GET | `/api/faq/{id}` | Detail FAQ | – |
| POST | `/api/faq` | Tambah FAQ | ✔ |
| PUT / PATCH | `/api/faq/{id}` | Ubah FAQ (PUT lengkap, PATCH sebagian) | ✔ |
| DELETE | `/api/faq/{id}` | Hapus FAQ | ✔ |
| GET | `/api/kategori-faq` | Daftar kategori + jumlah FAQ | – |
| GET | `/api/kategori-faq/{id}` | Detail kategori + daftar FAQ-nya (relasi) | – |
| POST / PUT / PATCH / DELETE | `/api/kategori-faq[/{id}]` | Kelola kategori | ✔ |
| GET | `/api/tim`, `/api/tim/{id}` | Anggota tim | – |
| POST / PUT / PATCH / DELETE | `/api/tim[/{id}]` | Kelola anggota tim | ✔ |

FAQ yang disembunyikan (`tampil: false`) hanya terlihat oleh admin yang mengirim token.

### Contoh: tambah FAQ

```bash
curl -X POST http://localhost:8000/api/faq \
  -H "Authorization: Bearer <token>" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"kategori_faq_id": 1, "pertanyaan": "Berapa lama satu permainan?", "jawaban": "Sekitar 45 menit.", "urutan": 80}'
```

Respons `201 Created`:

```json
{
  "data": {
    "id": 8,
    "pertanyaan": "Berapa lama satu permainan?",
    "jawaban": "Sekitar 45 menit.",
    "urutan": 80,
    "tampil": true,
    "kategori": { "id": 1, "nama": "Bermain" },
    "dibuat_oleh": "Nama Admin",
    "dibuat_at": "2026-12-12T15:15:00+07:00",
    "diubah_at": "2026-12-12T15:15:00+07:00"
  },
  "message": "FAQ berhasil ditambahkan."
}
```

### Aturan validasi

| Data | Field | Aturan |
|---|---|---|
| FAQ | `pertanyaan` | wajib, teks, maks. 200 |
| | `jawaban` | opsional, teks, maks. 2000 |
| | `urutan` | wajib, angka 0–100000 |
| | `tampil` | opsional, boolean (bawaan `true`) |
| | `kategori_faq_id` | opsional, harus ada di tabel `kategori_faq` |
| Kategori | `nama` | wajib, maks. 60, unik |
| | `deskripsi` | opsional, maks. 200 |
| | `urutan` | wajib, angka |
| Tim | `nama`, `peran` | wajib, maks. 100 |
| | `nim` | opsional, maks. 30 |
| | `urutan` | wajib, angka |

### Kode status

| Kode | Arti |
|---|---|
| 200 | Berhasil |
| 201 | Data berhasil dibuat |
| 401 | Token tidak ada/salah, atau email/password salah |
| 404 | Data atau endpoint tidak ditemukan |
| 405 | Metode HTTP tidak didukung |
| 422 | Validasi gagal; detail per field ada di `errors` |
| 429 | Terlalu banyak permintaan (login maks. 5×/menit, lainnya 60×/menit) |

Contoh respons `422`:

```json
{
  "message": "Pertanyaan wajib diisi. (dan 1 kesalahan lainnya)",
  "errors": {
    "pertanyaan": ["Pertanyaan wajib diisi."],
    "urutan": ["Urutan harus berupa angka."]
  }
}
```
