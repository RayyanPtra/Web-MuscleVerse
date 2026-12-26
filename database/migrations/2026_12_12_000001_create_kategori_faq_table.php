<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori FAQ (relasi one-to-many: satu kategori punya banyak FAQ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_faq', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
            $table->string('deskripsi', 200)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('kategori_faq')->insert([
            ['nama' => 'Bermain', 'deskripsi' => 'Aturan dan jumlah pemain', 'urutan' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Aplikasi & Akun', 'deskripsi' => 'HP, internet, progres, dan akun', 'urutan' => 20, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Produk', 'deskripsi' => 'Usia pemain dan cara mendapatkan boardgame', 'urutan' => 30, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_faq');
    }
};
