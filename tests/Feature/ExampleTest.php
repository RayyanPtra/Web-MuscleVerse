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
