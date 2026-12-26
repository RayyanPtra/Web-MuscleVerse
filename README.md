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

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate          # membuat tabel + isi awal FAQ & kategori
php artisan admin:buat email@contoh.com --nama="Nama Admin"
php artisan serve
```

Isi `.env` juga dengan `MUSCLEVERSE_API_URL` (API game) dan `MUSCLEVERSE_ADMIN_KEY` (kunci admin API; jangan di-commit).

Tes otomatis: `php artisan test`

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
