# Panduan Tim — Cara Kerja Website Muscle Verse

Dokumen ini untuk anggota Kelompok 4 sebagai bahan persiapan presentasi dan tanya-jawab. Bacalah dari atas; bagian terakhir berisi contoh pertanyaan dosen beserta jawabannya.

---

## 1. Gambaran besar

Website ini punya **dua sumber data**:

```
                    ┌──────────────────────────────┐
 Browser  ───────►  │  Website Laravel (repo ini)  │
 (pengunjung,       │                              │
  pemain, admin)    │  ├─ Database SQLite sendiri ─┼─► FAQ, kategori FAQ, tim,
                    │  │                           │   akun admin, session, token API
                    │  │                           │
                    │  └─ HTTP ke API game ────────┼─► Akun pemain, room, progres,
                    └──────────────────────────────┘   kartu, leaderboard
                                                       (database di VPS tim)
```

- **Database website (SQLite)** → data yang hanya dipakai website: FAQ, kategori FAQ, anggota tim, akun admin.
- **API game di VPS** → data permainan yang juga dipakai aplikasi AR di HP. Website **tidak menyimpan** data pemain, hanya mengambil/mengubahnya lewat HTTP.

Jadi kalau pemain membuka kartu di aplikasi HP, kartu itu langsung terlihat juga di halaman akun website, karena keduanya membaca database yang sama di VPS.

---

## 2. Peta folder (di mana letak kodenya)

| Yang dicari | Letak |
|---|---|
| Daftar URL halaman web | `routes/web.php` |
| Daftar URL REST API | `routes/api.php` |
| Model (tabel database) | `app/Models/` — `Faq`, `KategoriFaq`, `TeamMember`, `User` |
| Controller halaman publik | `app/Http/Controllers/` — `HomeController`, `AuthController` (login pemain), `AccountController` (halaman akun), `LeaderboardController` |
| Controller panel admin | `app/Http/Controllers/Admin/` |
| Controller REST API | `app/Http/Controllers/Api/` |
| Aturan validasi | `app/Http/Requests/` |
| Format JSON API | `app/Http/Resources/` |
| Penghubung ke API game | `app/Services/MuscleVerseApi.php` (pemain), `MuscleVerseAdminApi.php` (admin) |
| Pengolah data progres pemain | `app/Support/ProgressPresenter.php` |
| Middleware login pemain | `app/Http/Middleware/` |
| Struktur tabel | `database/migrations/` |
| Tampilan (Blade) | `resources/views/` — `home`, `guidebook`, `akun`, `leaderboard` (+ `leaderboard/_room`), `auth/`, `admin/` |
| Komponen Blade kecil | `resources/views/components/` (ikon, maskot, karakter, avatar) |
| Daftar model 3D per level | `config/muscleverse.php` |
| CSS | `public/css/style.css` |
| JavaScript | `public/js/main.js` (menu, tab, konfirmasi, penghitung karakter & pratinjau kartu admin, tombol "Lihat 3D"), `public/js/viewer3d.js` (model 3D), `public/js/leaderboard.js` (refresh otomatis hasil room) |
| File model 3D (FBX) & tekstur | `public/assets/level1/`, `public/assets/level2/`. Level 3 memakai ulang `Molekul.fbx` dari Level 1 (diatur di bagian bawah `config/muscleverse.php`) |
| Foto boardgame | `public/images/boardgame/` — dibaca otomatis oleh `app/Support/BoardgamePhotos.php`. `isi-kotak.jpg` = foto utama, `01-nama.jpg`, `02-nama.jpg`, ... = galeri (angka = urutan, sisa nama = keterangan) |
| Tes otomatis | `tests/Feature/` |

---

## 3. Penjelasan per fitur

### 3.1 Beranda & Guidebook

- `GET /` → `HomeController` mengambil FAQ (yang `tampil = true`, dikelompokkan per kategori) dan anggota tim dari database, lalu mengirimnya ke view `home.blade.php`.
- Bagian lain (cara bermain, jenis kartu, resource, level) ditulis langsung di Blade.
- `GET /guidebook` → halaman aturan lengkap, bisa dicetak/disimpan PDF (tombol memanggil `window.print()`, CSS khusus cetak ada di `@media print`).

### 3.2 Penampil model 3D

- Memakai library **three.js** (disimpan di `public/vendor/three`, tidak perlu internet).
- Daftar model, bagian yang bisa diklik, dan langkah animasi ditulis di `config/muscleverse.php`, lalu dikirim ke JavaScript.
- `public/js/viewer3d.js` memuat file `.fbx`, mengatur kamera (putar/zoom), menyorot bagian yang diklik, dan menjalankan animasi per langkah.
- Loader FBX diberi sedikit perbaikan (`[Muscle Verse patch]`) karena file ekspor Blender kami punya data animasi yang tidak lengkap.
- Model Level 2 memakai animasi bawaan file FBX (`'type' => 'klip-fbx'`). Level 3 sementara memakai model molekul ATP yang sama dengan Level 1, karena kartu Materi Level 3 di aplikasi juga memakai `Molekul.fbx`.
- Tombol **Lihat 3D** di kartu level beranda (atribut `data-show-level`) menggulir ke penampil 3D sekaligus membuka tab level yang sesuai.

### 3.3 Login & halaman akun pemain

Alurnya:

1. Pemain mengisi username & password di `/masuk`.
2. `AuthController@login` memvalidasi input, lalu `MuscleVerseApi::login()` mengirim `POST /auth/login` ke API game.
3. Kalau berhasil, API mengembalikan **token**. Website menyimpan token itu di **session** (`session('player')`), bukan di database.
4. `/akun` dilindungi middleware `EnsurePlayerLoggedIn`. `AccountController` memanggil 4 endpoint API game **sekaligus (paralel, `Http::pool`)** dengan token pemain: `/me`, `/rooms/active`, `/levels`, `/library`.
5. `ProgressPresenter` merapikan data JSON itu (warna resource, persentase, status kartu) supaya mudah ditampilkan.
6. Kalau token kedaluwarsa (API membalas 401), session dihapus dan pemain diminta login ulang. Kalau satu endpoint error, bagian lain tetap tampil.

Karena setiap pemain memakai **token miliknya sendiri**, data yang tampil otomatis berbeda per akun.

### 3.4 Leaderboard (`/leaderboard`)

- `LeaderboardController@index` mengambil peringkat global dari API game (`GET /leaderboard?limit=50`) lewat `MuscleVerseApi::leaderboard()`. Endpoint ini publik, jadi **tidak perlu login**.
- Pengunjung bisa mencari hasil satu room dengan kode room (contoh `MV-4847`). Kode dicek dulu dengan pola huruf/angka/tanda minus sebelum dikirim ke API (`GET /leaderboard/rooms/{kode}`).
- Kalau room masih **menunggu** atau **berjalan**, `public/js/leaderboard.js` memuat ulang hasil room setiap 30 detik lewat `GET /leaderboard/room/{kode}` (balasan JSON berisi HTML potongan `leaderboard/_room`). Refresh berhenti saat tab browser tidak sedang dibuka.
- Hasil dari API disimpan di **cache 20 detik**, karena API game membatasi 60 permintaan per menit. Banyak pengunjung sekaligus tetap hanya memicu satu permintaan per 20 detik.
- Tabel "Aturan Poin" diambil dari API (`aturan_poin`), jadi kalau nilai poin di server diubah, halaman ikut berubah. Di Guidebook bagian 10 nilainya ditulis manual (10/6/4/2/1).
- Kalau API error atau tidak bisa dihubungi, halaman tetap tampil dengan pesan singkat. Detail error dari server **tidak** diteruskan ke pengunjung.
- Waktu dari API (UTC) diubah ke WIB.

### 3.5 Panel admin (`/admin`)

- Admin login memakai tabel `users` dan sistem `Auth` bawaan Laravel. Akun admin dibuat lewat terminal: `php artisan admin:buat email --nama="Nama"`.
- Semua halaman admin dilindungi middleware `auth`; login dibatasi 5 percobaan per menit (`throttle:5,1`).

| Menu | Data di mana | Operasi |
|---|---|---|
| FAQ | SQLite | Create, Read, Update, Delete |
| Kategori | SQLite | Create, Read, Update, Delete |
| Tim | SQLite | Create, Read, Update, Delete |
| Kartu | API game | Read, Update, hapus halaman/isi (kartu fisik tidak bisa dihapus karena kodenya tercetak di kartu AR) |
| Pemain | API game | Read, Update, reset password, Delete |

Menu Kartu & Pemain memanggil endpoint admin API game dengan header `X-Admin-Key`. Kunci ini hanya ada di `.env` server, **tidak pernah dikirim ke browser**.

Detail menu **Kartu**:

- Filter tipe: Materi, Pengetahuan, Tantangan, Kejadian, Recovery, Battle.
- Isi kartu maksimal **5.000 karakter** (dicek di browser lewat `maxlength` dan di server lewat validasi). Ada penghitung karakter di bawah kolom isi.
- Saat menyimpan, website mengambil data kartu terbaru dari API dulu, lalu hanya mengirim kolom yang **benar-benar berubah** (`CardController::changes()`). Kalau tidak ada yang berubah, tidak ada yang dikirim.
- Kartu Materi punya **pratinjau per halaman** yang berubah saat mengetik. Halaman dipisah baris kosong, dan judulnya adalah teks sebelum tanda `:`. Halaman tanpa judul ditandai kuning. Pratinjau dibuat dengan `textContent`, jadi isi kartu tidak pernah dijalankan sebagai HTML.

### 3.6 REST API website (`/api`)

- 19 endpoint, dokumentasi lengkap di `README.md` dan bisa dilihat di `GET /api`.
- **Baca (GET)** terbuka untuk umum; **tambah/ubah/hapus** wajib token.
- Token dibuat dengan **Laravel Sanctum**: `POST /api/login` (email + password admin) → token berlaku 7 hari, disimpan (dalam bentuk hash) di tabel `personal_access_tokens`. Token dikirim di header `Authorization: Bearer <token>`.
- **Validasi** memakai FormRequest (`app/Http/Requests`). Kelas yang sama dipakai panel admin dan API, jadi aturannya selalu sama.
- **Format JSON** memakai API Resource (`app/Http/Resources`), sehingga nama field rapi dan relasi ikut tampil (contoh: `kategori: {id, nama}`).
- Semua error di `/api` dibalas JSON (bukan halaman HTML), diatur di `bootstrap/app.php`.
- `PUT` = ubah lengkap (semua field wajib), `PATCH` = ubah sebagian.

### 3.7 Database & relasi

| Tabel | Isi | Relasi |
|---|---|---|
| `users` | akun admin | punya banyak `faqs` dan `team_members` (kolom `dibuat_oleh`) |
| `kategori_faq` | kategori FAQ | punya banyak `faqs` |
| `faqs` | pertanyaan & jawaban | milik satu `kategori_faq` dan satu `users` |
| `team_members` | anggota tim | milik satu `users` |
| `personal_access_tokens` | token API Sanctum | milik `users` |
| `sessions`, `cache`, `jobs` | bawaan Laravel | – |

Di Eloquent:

```php
$kategori->faqs;        // hasMany  → semua FAQ dalam kategori
$faq->kategori;         // belongsTo → kategori FAQ ini
$faq->pembuat;          // belongsTo → admin yang membuat
$user->faqs;            // hasMany  → FAQ buatan admin ini
```

Foreign key memakai `nullOnDelete`: kategori dihapus → FAQ-nya tetap ada, kolom kategorinya menjadi kosong.

Isi awal (7 FAQ dan 3 kategori) dimasukkan lewat migration, jadi `php artisan migrate` langsung menghasilkan data contoh.

### 3.8 Keamanan yang sudah dipasang

- **CSRF token** di semua form (`@csrf`).
- **Escape output** Blade `{{ }}` mencegah XSS; jawaban FAQ ditampilkan dengan `nl2br(e(...))`.
- **Password admin di-hash** (bcrypt), token Sanctum disimpan dalam bentuk hash.
- **Rate limit** login web & API, serta endpoint admin.
- **Konfirmasi** sebelum hapus/menonaktifkan data.
- **Kunci admin API** dan token pemain hanya di server (`.env` / session), tidak pernah tampil di browser.
- **Semua panggilan ke API game dilakukan dari server Laravel**, bukan dari JavaScript di browser. Kunci admin aman, dan halaman HTTPS tidak terkena masalah *mixed content*.
- **Pesan error API disaring**: halaman hanya menampilkan pesan singkat, bukan detail teknis dari server.
- `.env` dan file database tidak ikut masuk GitHub (`.gitignore`). Daftar variabel yang perlu diisi ada di `.env.example` (`MUSCLEVERSE_API_URL`, `MUSCLEVERSE_ADMIN_KEY`, `MUSCLEVERSE_API_HOST`).

### 3.9 Tes otomatis

`php artisan test` menjalankan **68 tes**. API game diganti tiruan (`Http::fake`), jadi tes tidak pernah mengubah data asli di VPS.

| File | Yang dites |
|---|---|
| `PlayerAuthTest` | login/daftar pemain, halaman akun, token kedaluwarsa |
| `AdminPanelTest` | login admin, CRUD FAQ & tim, relasi FAQ |
| `AdminKategoriTest` | CRUD kategori, hapus kategori tidak menghapus FAQ |
| `AdminPlayerPanelTest`, `AdminCardPanelTest` | kelola pemain & kartu lewat API game (termasuk "kirim hanya yang berubah" dan batas 5.000 karakter) |
| `LeaderboardTest` | peringkat global, cari room, cache, error API tidak bocor, kode room tidak valid |
| `RestApiTest` | semua endpoint REST API, validasi 422, token 401, 404 |

---

## 4. Contoh pertanyaan dosen & jawabannya

### Web, Blade, MVC & CRUD

**Apa itu MVC di project ini?**
Model = kelas di `app/Models` yang mewakili tabel (misal `Faq`). View = file Blade di `resources/views`. Controller = kelas di `app/Http/Controllers` yang menerima request, memanggil model, lalu mengirim data ke view. Contoh: `Admin\FaqController@index` mengambil `Faq::with('kategori')->urut()->get()` lalu mengirimnya ke `admin/faq/index.blade.php`.

**Tunjukkan CRUD-nya.**
Panel admin → FAQ (atau Kategori/Tim): tombol *Tambah* (Create), tabel (Read), *Ubah* (Update), *Hapus* (Delete). Route-nya `Route::resource('faq', ...)` di `routes/web.php`.

**Kenapa form bisa mengirim PUT/DELETE padahal HTML hanya punya GET/POST?**
Blade `@method('PUT')` / `@method('DELETE')` menambahkan input tersembunyi `_method`, lalu Laravel memperlakukannya sebagai PUT/DELETE.

**Apa fungsi `@csrf`?**
Menambahkan token rahasia di form supaya situs lain tidak bisa mengirim form atas nama admin (serangan CSRF).

**Bagaimana website membedakan pemain A dan pemain B?**
Setelah login, token milik pemain disimpan di session. Setiap request ke API game memakai token itu, dan API hanya mengembalikan data pemilik token.

### REST API, JSON & Validasi

**Apa bedanya halaman web dan REST API?**
Halaman web mengembalikan HTML untuk manusia. REST API mengembalikan JSON untuk program lain (aplikasi, Postman, dsb.) dan memakai metode HTTP sesuai aksinya: GET baca, POST tambah, PUT/PATCH ubah, DELETE hapus.

**Bagaimana API diamankan?**
Endpoint tulis memakai middleware `auth:sanctum`. Admin login lewat `POST /api/login`, mendapat token, lalu mengirimnya di header `Authorization: Bearer`. Tanpa token → 401.

**Di mana validasinya? Apa yang terjadi kalau data salah?**
Di FormRequest, misalnya `app/Http/Requests/FaqRequest.php`. Kalau gagal, API membalas **422** dengan pesan per field di `errors`; di panel admin pesannya muncul di bawah kolom form.

**Apa bedanya PUT dan PATCH di API ini?**
PUT mengganti data lengkap, jadi `pertanyaan` dan `urutan` wajib. PATCH mengubah sebagian, cukup kirim field yang diubah (misal hanya `{"tampil": false}`).

**Kenapa memakai API Resource?**
Supaya format JSON konsisten dan terkontrol: hanya field yang perlu yang dikirim (misal password admin tidak pernah ikut), dan data relasi bisa ditambahkan.

**Status code apa saja yang dipakai?**
200 berhasil, 201 dibuat, 401 belum login/token salah, 404 tidak ditemukan, 405 metode salah, 422 validasi gagal, 429 terlalu banyak request.

### Database, Eloquent & Relasi

**Relasi apa saja yang ada?**
One-to-many: kategori → FAQ, admin → FAQ, admin → anggota tim. Lihat bagian 3.7.

**Bagaimana relasi ditulis di Laravel?**
Di model: `hasMany` di sisi "satu" (`KategoriFaq::faqs()`), `belongsTo` di sisi "banyak" (`Faq::kategori()`). Di database lewat foreign key di migration: `foreignId('kategori_faq_id')->constrained('kategori_faq')`.

**Apa yang terjadi kalau kategori dihapus?**
FAQ di dalamnya tidak ikut terhapus; kolom `kategori_faq_id` menjadi NULL karena foreign key memakai `nullOnDelete()`. Di beranda FAQ itu masuk kelompok "Lainnya".

**Apa itu migration?**
File PHP yang mendefinisikan struktur tabel. Dengan `php artisan migrate`, semua anggota tim dan server punya struktur database yang sama tanpa membuat tabel manual.

**Apa itu Eloquent `with()`?**
Eager loading: mengambil data relasi sekaligus (misal FAQ + kategorinya) supaya tidak terjadi banyak query berulang (masalah N+1).

**Database-nya apa? Kenapa SQLite?**
Website memakai SQLite karena datanya kecil (FAQ, tim, admin) dan tidak butuh server database terpisah. Data permainan ada di database API game di VPS.

### GitHub, Deploy & Live Demo

**Di mana kode website disimpan?**
Di repo GitHub milik sendiri (bukan repo kolaborasi API/Unity). File rahasia (`.env`, database, `vendor/`) tidak ikut karena `.gitignore`. Setiap perubahan disimpan dengan `git add .`, `git commit -m "..."`, lalu `git push`.

**Bagaimana alur deploy-nya?**
Website pernah dijalankan di VPS percobaan (Ubuntu 24.04, nginx, PHP 8.3, SQLite). Urutannya:

1. Kirim kode ke server (dari GitHub, atau arsip `.tgz` lewat `scp`).
2. Di server: `composer install --no-dev --optimize-autoloader`.
3. Buat `.env` dari `.env.example`, isi `APP_KEY` (`php artisan key:generate`), `APP_ENV=production`, `APP_DEBUG=false`, dan alamat serta kunci API game.
4. `php artisan migrate --force` untuk membuat tabel SQLite.
5. Beri izin tulis ke web server: `chown -R www-data:www-data storage bootstrap/cache database`.
6. Cache konfigurasi supaya cepat: `php artisan config:cache`, `route:cache`, `view:cache`.
7. nginx mengarah ke folder `public/`, jadi file di luar `public/` (termasuk `.env`) tidak bisa dibuka dari browser.

Untuk update cukup ulangi langkah 1, 2, 4, 5, dan 6. `.env` dan database di server tidak tertimpa.

**Kenapa `APP_DEBUG` harus `false` di server?**
Kalau `true`, pesan error ikut menampilkan lokasi file, nomor baris, dan potongan kode server. Informasi itu memudahkan orang luar mencari celah. Detail error tetap tersimpan di `storage/logs` untuk dicek tim.

---

## 5. Cara mencoba REST API (GET, POST, PUT, PATCH, DELETE)

### 5.1 Persiapan

1. Jalankan website: `php artisan serve` → alamatnya `http://127.0.0.1:8000`.
   Setelah deploy, ganti alamat ini dengan alamat website online.
2. Pastikan sudah punya akun admin (`php artisan admin:buat email@contoh.com --nama="Nama"`).
3. Pilih alat untuk mengirim request:

| Alat | Cocok untuk | Catatan |
|---|---|---|
| **Browser** | GET saja | Cukup buka `http://127.0.0.1:8000/api/faq` |
| **Postman** | semua metode, paling mudah untuk demo | Unduh di postman.com |
| **Thunder Client** | semua metode, langsung di VS Code | Pasang dari menu Extensions |
| **curl** | semua metode, lewat terminal | Di Windows pakai **Git Bash**. Di PowerShell tulis `curl.exe`, bukan `curl` |

### 5.2 Arti tiap metode

| Metode | Arti | Contoh di API ini | Perlu token? |
|---|---|---|---|
| **GET** | Mengambil/membaca data | `GET /api/faq` | Tidak |
| **POST** | Menambah data baru | `POST /api/faq` | Ya |
| **PUT** | Mengubah data secara **lengkap** (semua field wajib dikirim) | `PUT /api/faq/8` | Ya |
| **PATCH** | Mengubah **sebagian** data (cukup field yang diubah) | `PATCH /api/faq/8` | Ya |
| **DELETE** | Menghapus data | `DELETE /api/faq/8` | Ya |

`/api/login` dan `/api/logout` memakai POST karena keduanya "melakukan aksi", bukan membaca data.

### 5.3 Langkah lewat Postman / Thunder Client

Untuk **setiap** request:

1. Pilih metode di kotak kiri (GET / POST / PUT / PATCH / DELETE).
2. Tulis URL, misalnya `http://127.0.0.1:8000/api/faq`.
3. Tab **Headers** → tambahkan `Accept: application/json`.
4. Kalau butuh token: tab **Authorization** (Postman) / **Auth** (Thunder Client) → pilih **Bearer Token** → tempel token.
5. Kalau mengirim data (POST/PUT/PATCH): tab **Body** → pilih **raw** + **JSON** (Postman) / **JSON** (Thunder Client) → tulis datanya.
6. Klik **Send**, lalu lihat **status code** dan isi JSON di bawah.

### 5.4 Contoh lengkap, berurutan

Contoh di bawah memakai curl (Git Bash). Di Postman, isi metode, URL, header, dan body yang sama.

**① GET — lihat daftar FAQ (tanpa token)**

```bash
curl http://127.0.0.1:8000/api/faq
```

Hasil **200**: `{"data": [ {"id": 1, "pertanyaan": "...", "kategori": {"id": 1, "nama": "Bermain"}}, ... ], "links": {...}, "meta": {...}}`

Variasi:

```bash
curl http://127.0.0.1:8000/api/faq/1                 # satu FAQ
curl "http://127.0.0.1:8000/api/faq?kategori=1"      # filter kategori
curl "http://127.0.0.1:8000/api/faq?cari=password"   # cari kata
curl "http://127.0.0.1:8000/api/faq?per_page=3"      # 3 per halaman
curl http://127.0.0.1:8000/api/kategori-faq/1        # kategori + daftar FAQ-nya (relasi)
curl http://127.0.0.1:8000/api/tim                   # anggota tim
```

**② POST tanpa token — harus ditolak**

```bash
curl -X POST http://127.0.0.1:8000/api/faq
```

Hasil **401**: `{"message": "Token tidak ada atau tidak valid. Login dulu lewat POST /api/login."}`

**③ POST /api/login — ambil token**

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email": "email@contoh.com", "password": "password-admin"}'
```

Hasil **200**:

```json
{ "message": "Login berhasil.", "token": "3|AbCdEf...", "token_type": "Bearer", "expires_at": "...", "user": {...} }
```

Salin isi `token`. Agar tidak perlu menempel berulang kali di Git Bash:

```bash
TOKEN="3|AbCdEf..."
```

**④ POST dengan data salah — validasi**

```bash
curl -X POST http://127.0.0.1:8000/api/faq \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"pertanyaan": "", "urutan": "abc"}'
```

Hasil **422**:

```json
{ "message": "Pertanyaan wajib diisi. (dan 1 kesalahan lainnya)",
  "errors": { "pertanyaan": ["Pertanyaan wajib diisi."], "urutan": ["Urutan harus berupa angka."] } }
```

**⑤ POST dengan data benar — tambah FAQ**

```bash
curl -X POST http://127.0.0.1:8000/api/faq \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"kategori_faq_id": 1, "pertanyaan": "Berapa lama satu permainan?", "jawaban": "Sekitar 45 menit.", "urutan": 80}'
```

Hasil **201**: data FAQ baru, termasuk `id` (misalnya `8`), `kategori`, dan `dibuat_oleh`. Catat `id`-nya untuk langkah berikut.

**⑥ PATCH — ubah sebagian**

```bash
curl -X PATCH http://127.0.0.1:8000/api/faq/8 \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"jawaban": "Sekitar 45–60 menit."}'
```

Hasil **200**: hanya `jawaban` yang berubah, field lain tetap.

**⑦ PUT — ubah lengkap**

```bash
curl -X PUT http://127.0.0.1:8000/api/faq/8 \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"kategori_faq_id": 1, "pertanyaan": "Berapa lama satu ronde?", "jawaban": "Sekitar 1 jam.", "urutan": 80, "tampil": true}'
```

Hasil **200**. Kalau field wajib (`pertanyaan`, `urutan`) tidak dikirim, hasilnya **422** — inilah bedanya dengan PATCH.

**⑧ DELETE — hapus**

```bash
curl -X DELETE http://127.0.0.1:8000/api/faq/8 \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

Hasil **200**: `{"message": "FAQ \"Berapa lama satu ronde?\" berhasil dihapus."}`
Kalau dijalankan lagi → **404** karena datanya sudah tidak ada.

**⑨ GET /api/me dan POST /api/logout**

```bash
curl http://127.0.0.1:8000/api/me -H "Authorization: Bearer $TOKEN"
curl -X POST http://127.0.0.1:8000/api/logout -H "Authorization: Bearer $TOKEN"
```

Setelah logout, token yang sama tidak bisa dipakai lagi (**401**).

### 5.5 Kategori & tim

Caranya sama persis, hanya URL dan isi datanya yang berbeda:

| Aksi | Metode & URL | Contoh body JSON |
|---|---|---|
| Tambah kategori | `POST /api/kategori-faq` | `{"nama": "Teknis", "deskripsi": "Masalah HP", "urutan": 40}` |
| Ubah kategori | `PATCH /api/kategori-faq/4` | `{"nama": "Teknis & Perangkat"}` |
| Hapus kategori | `DELETE /api/kategori-faq/4` | – (FAQ di dalamnya tidak ikut terhapus) |
| Tambah anggota tim | `POST /api/tim` | `{"nama": "Rani", "peran": "Programmer", "nim": "12345", "urutan": 10}` |
| Ubah anggota tim | `PATCH /api/tim/1` | `{"peran": "Desainer"}` |
| Hapus anggota tim | `DELETE /api/tim/1` | – |

### 5.6 Kalau hasilnya tidak sesuai

| Yang muncul | Penyebab umum |
|---|---|
| **401** | Lupa header `Authorization: Bearer ...`, token salah ketik, atau sudah logout/kedaluwarsa (7 hari) |
| **404** | `id` tidak ada, atau URL salah ketik (misal `/api/faqs` — yang benar `/api/faq`) |
| **405** | Metode salah, misal `POST /api/faq/8` (seharusnya PUT/PATCH/DELETE) |
| **422** | Data tidak lolos validasi; baca bagian `errors` |
| **429** | Terlalu sering mencoba (login maks. 5×/menit); tunggu sebentar |
| Data tidak terbaca / 422 padahal sudah benar | Body belum diset ke **JSON**, atau header `Content-Type: application/json` tidak ada |
| PowerShell error `Invoke-WebRequest` | Pakai `curl.exe`, atau lebih mudah pakai Git Bash / Postman |

---

## 6. Urutan live demo (saran)

1. Buka beranda → tunjukkan hero, penampil 3D (putar, klik bagian, jalankan animasi), mockup aplikasi, FAQ per kategori.
2. Login sebagai pemain → halaman akun: pustaka kartu, room aktif, syarat level (data asli dari API game).
3. Buka **Leaderboard** → peringkat global, lalu cari satu kode room untuk menunjukkan juara dan progres tiap pemain.
4. Login panel admin → tambah FAQ dengan kategori → buka beranda, FAQ baru muncul → ubah → hapus.
5. Panel admin → Kategori → tunjukkan jumlah FAQ per kategori (relasi).
6. REST API (Postman / curl):
   - `GET /api/faq` (publik)
   - `POST /api/faq` tanpa token → 401
   - `POST /api/login` → dapat token
   - `POST /api/faq` dengan data salah → 422
   - `POST /api/faq` benar → 201, lalu `PATCH`, `DELETE`
   - `GET /api/kategori-faq/1` → kategori beserta daftar FAQ-nya
7. Jalankan `php artisan test` → 68 tes (1 dilewati bila folder foto sudah berisi).
