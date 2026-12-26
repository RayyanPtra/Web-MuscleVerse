<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('pertanyaan', 200);
            $table->text('jawaban')->nullable();   // kosong = tampil "Menyusul."
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('tampil')->default(true);
            $table->timestamps();
        });

        // Isi awal = FAQ yang sebelumnya ditulis langsung di beranda
        $now = now();
        $rows = [
            ['Berapa orang yang bisa bermain?', 'Muscle Verse dimainkan oleh 2 sampai 4 pemain dalam satu room.'],
            ['Apakah wajib menggunakan HP?', 'Ya. Aplikasi dipakai untuk memindai kartu, menampilkan AR, dan mencatat resource. Setiap pemain disarankan memakai HP masing-masing.'],
            ['Apakah perlu koneksi internet?', 'Ya, untuk masuk akun, membuat atau bergabung ke room, dan mode Battle yang berjalan online.'],
            ['Bagaimana jika permainan belum selesai?', 'Progres tersimpan otomatis. Buka menu Lanjutkan di aplikasi. Room tanpa aktivitas selama 14 hari akan berakhir otomatis.'],
            ['Saya lupa password akun, bagaimana?', 'Minta guru atau admin untuk mereset password akunmu.'],
            ['Untuk usia berapa permainan ini?', null],
            ['Di mana saya bisa mendapatkan boardgame ini?', null],
        ];
        DB::table('faqs')->insert(array_map(fn ($r, $i) => [
            'pertanyaan' => $r[0], 'jawaban' => $r[1], 'urutan' => ($i + 1) * 10, 'tampil' => true,
            'created_at' => $now, 'updated_at' => $now,
        ], $rows, array_keys($rows)));
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
