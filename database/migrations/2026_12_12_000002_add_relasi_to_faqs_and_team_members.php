<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Relasi tabel:
 * - faqs.kategori_faq_id  → kategori_faq.id  (FAQ belongsTo Kategori)
 * - faqs.dibuat_oleh      → users.id         (FAQ belongsTo User/admin)
 * - team_members.dibuat_oleh → users.id      (Anggota tim belongsTo User/admin)
 *
 * Kalau kategori/admin dihapus, kolomnya menjadi NULL (data FAQ & tim tidak ikut terhapus).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            $table->foreignId('kategori_faq_id')->nullable()->after('id')->constrained('kategori_faq')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->after('tampil')->constrained('users')->nullOnDelete();
        });

        Schema::table('team_members', function (Blueprint $table) {
            $table->foreignId('dibuat_oleh')->nullable()->after('urutan')->constrained('users')->nullOnDelete();
        });

        // Masukkan FAQ awal ke kategorinya
        $kategori = DB::table('kategori_faq')->pluck('id', 'nama');
        $peta = [
            'Bermain' => ['Berapa orang yang bisa bermain?', 'Bagaimana jika permainan belum selesai?'],
            'Aplikasi & Akun' => ['Apakah wajib menggunakan HP?', 'Apakah perlu koneksi internet?', 'Saya lupa password akun, bagaimana?'],
            'Produk' => ['Untuk usia berapa permainan ini?', 'Di mana saya bisa mendapatkan boardgame ini?'],
        ];
        foreach ($peta as $nama => $pertanyaan) {
            if (isset($kategori[$nama])) {
                DB::table('faqs')->whereIn('pertanyaan', $pertanyaan)->update(['kategori_faq_id' => $kategori[$nama]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibuat_oleh');
        });
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibuat_oleh');
            $table->dropConstrainedForeignId('kategori_faq_id');
        });
    }
};
