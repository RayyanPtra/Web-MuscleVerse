<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Mengisi anggota Tim Muscle Verse (Kelompok 4) supaya bagian Tim di beranda
| langsung terisi di setiap laptop dan server.
| Anggota yang sudah ada (NIM atau nama sama, misalnya diketik lewat panel admin)
| dilewati, jadi tidak muncul dobel. Perubahan berikutnya cukup lewat Admin → Tim.
*/
return new class extends Migration
{
    private const ANGGOTA = [
        ['Frezzy Alva Wijaksana', 'UI/UX Desain', '707082400103'],
        ['Aditya Bagus Pratama', 'AR, Backend', '707082400071'],
        ['Mohammad Rayyan Putera Hindam', 'Frontend, Backend', '707082400011'],
        ['Valda Fujio Areza', 'Frontend, UI/UX Desain', '707082400005'],
        ['Muhammad Yusuf Ekhar Putraramadhana', '3D Desainer, Logistik', '707082400125'],
        ['Alfan Abdul Ghany', 'Desainer, UI/UX', '707082400035'],
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::ANGGOTA as $i => [$nama, $peran, $nim]) {
            $sudahAda = DB::table('team_members')
                ->where(fn ($q) => $q->where('nim', $nim)->orWhere('nama', $nama))
                ->exists();

            if (! $sudahAda) {
                DB::table('team_members')->insert([
                    'nama' => $nama,
                    'peran' => $peran,
                    'nim' => $nim,
                    'urutan' => ($i + 1) * 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::ANGGOTA as [$nama, , $nim]) {
            DB::table('team_members')->where('nama', $nama)->where('nim', $nim)->delete();
        }
    }
};
