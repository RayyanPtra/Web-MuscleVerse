<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_foto_boardgame_tampil_otomatis_dari_folder(): void
    {
        $dir = public_path(\App\Support\BoardgamePhotos::FOLDER);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $files = ['isi-kotak.png' => $png, '02-zz_tes_kartu.png' => $png, '01-zz-tes-papan.png' => $png, 'zz-tes-rusak.jpg' => 'bukan gambar'];

        $existing = array_map('basename', glob($dir.'/*'));
        if (array_intersect(array_keys($files), $existing)) {
            $this->markTestSkipped('Folder foto sudah berisi file dengan nama yang sama.');
        }

        try {
            foreach ($files as $name => $bytes) {
                file_put_contents($dir.'/'.$name, $bytes);
            }

            $html = $this->get('/')->assertOk()->getContent();
            $this->assertStringContainsString('images/boardgame/isi-kotak.png', $html);
            $this->assertStringContainsString('Zz tes papan', $html);
            $this->assertStringContainsString('Zz tes kartu', $html);
            $this->assertStringNotContainsString('zz-tes-rusak', $html);   // file rusak dilewati
            $this->assertLessThan(strpos($html, 'Zz tes kartu'), strpos($html, 'Zz tes papan')); // urut nomor
            $this->assertStringNotContainsString('Foto isi kotak menyusul', $html);
            $this->assertStringContainsString('data-caption="Zz tes papan"', $html);   // dibuka lewat lightbox

            $this->get('/guidebook')->assertSee('images/boardgame/isi-kotak.png', false)
                ->assertSee('Zz tes papan')->assertSee('Zz tes kartu')
                ->assertDontSee('Foto isi kotak menyusul');
        } finally {
            foreach (array_keys($files) as $name) {
                @unlink($dir.'/'.$name);
            }
        }
    }

    public function test_tanpa_foto_tetap_menyusul(): void
    {
        $this->assertSame('Kartu tantangan', \App\Support\BoardgamePhotos::caption('02-kartu_tantangan'));

        $photos = \App\Support\BoardgamePhotos::all();
        if ($photos['main'] || $photos['gallery']) {
            $this->markTestSkipped('Folder foto sudah berisi foto.');
        }
        $this->get('/guidebook')->assertSee('Foto isi kotak menyusul');
    }

    public function test_anggota_tim_terisi_otomatis(): void
    {
        $this->assertSame(6, \App\Models\TeamMember::count());

        $this->get('/')
            ->assertSeeInOrder(['Frezzy Alva Wijaksana', 'Aditya Bagus Pratama', 'Mohammad Rayyan Putera Hindam',
                'Valda Fujio Areza', 'Muhammad Yusuf Ekhar Putraramadhana', 'Alfan Abdul Ghany'])
            ->assertSee('707082400011')
            ->assertDontSee('Nama dan peran anggota tim menyusul');
    }

    public function test_semua_faq_awal_sudah_punya_jawaban(): void
    {
        $this->assertSame(0, \App\Models\Faq::where(fn ($q) => $q->whereNull('jawaban')->orWhere('jawaban', ''))->count());
        $this->get('/')->assertSee('15 tahun ke atas')->assertDontSee('Menyusul.');
    }

    public function test_tombol_unduh_apk_mengikuti_pengaturan(): void
    {
        config(['muscleverse.apk.url' => null]);
        $this->get('/')->assertSee('Segera Hadir di Android')->assertDontSee('Unduh untuk Android');

        config(['muscleverse.apk.url' => 'https://drive.google.com/file/d/contoh/view', 'muscleverse.apk.versi' => 'v1.0']);
        $this->get('/')->assertSee('Unduh untuk Android')
            ->assertSee('href="https://drive.google.com/file/d/contoh/view"', false)
            ->assertSee('APK v1.0');

        // Link selain http/https ditolak
        config(['muscleverse.apk.url' => 'javascript:alert(1)']);
        $this->get('/')->assertSee('Segera Hadir di Android')->assertDontSee('javascript:alert', false);
    }
}
