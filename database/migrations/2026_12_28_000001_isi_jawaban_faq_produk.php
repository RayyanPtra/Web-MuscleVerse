<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Mengisi dua FAQ kategori "Produk" yang sebelumnya tampil "Menyusul.".
| Hanya diisi bila jawabannya masih kosong, jadi jawaban yang sudah diketik
| lewat panel admin (misalnya di server) tidak tertimpa.
*/
return new class extends Migration
{
    private const JAWABAN = [
        'Untuk usia berapa permainan ini?' =>
            'Muscle Verse cocok untuk usia 15 tahun ke atas (setara SMA). Materinya tentang sistem gerak dan fisiologi otot rangka, sehingga pas untuk pelajar SMA dan mahasiswa tahun awal.',
        'Di mana saya bisa mendapatkan boardgame ini?' =>
            'Saat ini Muscle Verse masih berupa prototipe untuk pembelajaran dan penelitian, jadi belum dijual umum. Aplikasi pendampingnya bisa diunduh lewat tombol di bagian Aplikasi Pendamping. Untuk mencoba boardgame-nya atau bekerja sama, hubungi tim Muscle Verse (Kelompok 4).',
    ];

    public function up(): void
    {
        foreach (self::JAWABAN as $pertanyaan => $jawaban) {
            DB::table('faqs')
                ->where('pertanyaan', $pertanyaan)
                ->where(fn ($q) => $q->whereNull('jawaban')->orWhere('jawaban', ''))
                ->update(['jawaban' => $jawaban, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Kosongkan lagi hanya bila jawabannya belum diubah lewat admin
        foreach (self::JAWABAN as $pertanyaan => $jawaban) {
            DB::table('faqs')
                ->where('pertanyaan', $pertanyaan)
                ->where('jawaban', $jawaban)
                ->update(['jawaban' => null, 'updated_at' => now()]);
        }
    }
};
