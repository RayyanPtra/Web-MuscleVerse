# Muscle Verse — Website Produk

Website promosi dan pendamping **Muscle Verse**, boardgame edukasi fisiologi otot dengan Augmented Reality (Kelompok 4, PWI2).

Dibangun dengan **Laravel 12** (PHP 8.2), Blade, Eloquent, dan Laravel Sanctum.

Penjelasan cara kerja tiap bagian, peta folder, dan contoh tanya-jawab ada di [docs/PANDUAN-TIM.md](docs/PANDUAN-TIM.md).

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

Akun `kelompok4` di server dosen (`202.10.47.91`) hanya punya **satu folder web resmi**, yaitu `~/api/public`. Folder itu berisi **API game** yang dipakai aplikasi AR, leaderboard, dan login pemain. Website ini diletakkan di folder terpisah lalu "ditempelkan" ke `/website` lewat jalan pintas (*symlink*):

```
~/api/                 ← API game (milik tim backend), JANGAN ditimpa
~/api/public/website   → jalan pintas ke ~/web/public
~/web/                 ← website ini
```

> ⚠️ **Jangan pakai `deploy-github` untuk website.** Skrip itu hanya bekerja di folder `~/api`: pilihan 1 menjalankan `git pull` di `~/api`, pilihan 2 memindahkan `~/api` ke cadangan lalu meng-clone repo baru ke sana. Kalau dipakai dengan repo website, **API game tergantikan** dan aplikasi AR ikut mati. Website di-deploy manual dengan langkah di bawah.

### Masuk ke server

Lewat Web Console dosen, atau SSH:

```bash
ssh kelompok4@202.10.47.91 -p 2222
```

### Pemasangan pertama

**1. Beri server izin membaca repo (repo ini privat).**
Cara paling aman memakai *deploy key*, yaitu kunci khusus server yang hanya bisa **membaca** satu repo ini:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/muscleverse_web -N "" -C "server-dosen-kelompok4"
cat ~/.ssh/muscleverse_web.pub
```

Salin hasil `cat` (satu baris berawalan `ssh-ed25519`), lalu di GitHub buka repo ini → **Settings → Deploy keys → Add deploy key**, tempel, dan **jangan** centang *Allow write access*.

Lalu buat pengaturan SSH-nya:

```bash
cat >> ~/.ssh/config <<'EOF'
Host github-web
    HostName github.com
    User git
    IdentityFile ~/.ssh/muscleverse_web
    IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config
ssh -T github-web        # berhasil bila muncul "You've successfully authenticated"
```

Kalau `ssh -T` macet atau ditolak (port 22 diblokir), ganti `HostName github.com` menjadi `HostName ssh.github.com` dan tambahkan baris `Port 443`.

> Cara lain adalah *Personal Access Token* (`https://TOKEN@github.com/...`), tetapi token itu ikut tersimpan di `.git/config` dan riwayat terminal. Deploy key lebih aman karena hanya bisa membaca repo ini.

**2. Ambil kode ke `~/web`.**

```bash
git clone git@github-web:RayyanPtra/Web-MuscleVerse.git ~/web
```

Kalau `~/web` sudah ada, lewati langkah ini dan cek asalnya dengan `git -C ~/web remote -v`.

**3. Pasang library dan siapkan database.**

```bash
cd ~/web
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
nano .env                 # isi sesuai tabel di bawah, simpan: Ctrl+O, Enter, Ctrl+X
php artisan migrate --force
php artisan admin:buat email@contoh.com --nama="Nama Admin"
```

Isi `.env` di server:

| Variabel | Nilai |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (wajib, supaya detail error tidak tampil ke pengunjung) |
| `APP_URL` | `https://kelompok4.pwi2.my.id/website` |
| `SESSION_PATH` | `/website` (cookie login website terpisah dari API di domain yang sama) |
| `SESSION_SECURE_COOKIE` | `true` (situs memakai HTTPS) |
| `MUSCLEVERSE_API_URL` | alamat API game (sudah terisi dari `.env.example`) |
| `MUSCLEVERSE_ADMIN_KEY` | kunci admin API, **diketik sendiri di server**, jangan dikirim lewat chat grup |

**4. Buat jalan pintas `/website`** (cukup sekali; lewati bila sudah ada):

```bash
ln -s ~/web/public ~/api/public/website
readlink -f ~/api/public/website     # harus menampilkan /home/kelompok4/web/public
```

Kalau `~/api` pernah di-clone ulang (misalnya lewat pilihan 2 `deploy-github`), jalan pintas ini ikut hilang dan perlu dibuat lagi.

**5. Simpan cache supaya cepat.**

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**6. Aturan nginx (dikerjakan dosen / admin server).**
Tanpa aturan ini hanya beranda yang terbuka, sedangkan `/website/masuk`, `/website/leaderboard`, dan halaman lain dijawab **404 oleh API**. Penyebabnya, file seperti `masuk` tidak ada, sehingga nginx menyerahkan permintaan ke `index.php` milik API. Akun mahasiswa tidak bisa mengubah nginx, jadi minta dosen menambahkan ini di konfigurasi `kelompok4.pwi2.my.id`:

```nginx
location /website {
    try_files $uri $uri/ /website/index.php?$query_string;
}
```

Aturan ini hanya berlaku untuk alamat `/website` dan tidak mengubah apa pun untuk API.

### Update setelah ada perubahan di GitHub

```bash
cd ~/web
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`.env`, database, dan akun admin di server tidak berubah saat update. Migration baru (misalnya isi FAQ atau anggota tim) otomatis masuk lewat `migrate --force`.

### Cek setelah deploy

| Buka | Harus |
|---|---|
| https://kelompok4.pwi2.my.id/website/ | Beranda tampil lengkap dengan gambar dan model 3D |
| https://kelompok4.pwi2.my.id/website/leaderboard | Halaman Leaderboard, **bukan** 404 |
| https://kelompok4.pwi2.my.id/website/masuk | Form masuk pemain |
| https://kelompok4.pwi2.my.id/website/admin | Form login admin |
| https://kelompok4.pwi2.my.id/api/... | API game tetap berjalan seperti biasa |

### Kalau ada masalah

| Gejala | Penyebab dan solusi |
|---|---|
| Hanya beranda yang terbuka, halaman lain 404 | Aturan nginx di langkah 6 belum dipasang |
| Halaman error 500 | Lihat log: `tail -n 50 ~/web/storage/logs/laravel.log` |
| Error *Permission denied* di `storage` atau `database` | `chmod -R ug+rwX ~/web/storage ~/web/bootstrap/cache ~/web/database` |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:cache` lagi |
| Link mengarah ke alamat tanpa `/website` | `APP_URL` di `.env` salah, perbaiki lalu `php artisan config:cache` |
| Login admin langsung keluar lagi | Cek `SESSION_PATH=/website` dan `SESSION_SECURE_COOKIE=true`, lalu `php artisan config:cache` |
| `git pull` ditolak (*Permission denied (publickey)*) | Deploy key belum ditambahkan di GitHub, atau `~/.ssh/config` salah |
| Disk penuh | Batas akun 4 GB. Cek dengan `du -sh ~/* \| sort -h`; file cadangan API yang lama bisa dibersihkan setelah dikonfirmasi pemiliknya |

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
