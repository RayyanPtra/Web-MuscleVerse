<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\KategoriFaq;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CRUD kategori FAQ di panel admin + pengelompokan FAQ di beranda. */
class AdminKategoriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_tamu_tidak_bisa_membuka_kategori(): void
    {
        $this->get('/admin/kategori')->assertRedirect('/admin/masuk');
        $this->post('/admin/kategori', ['nama' => 'X', 'urutan' => 1])->assertRedirect('/admin/masuk');
        $this->assertSame(3, KategoriFaq::count());
    }

    public function test_crud_kategori(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/kategori')->assertOk()->assertSeeInOrder(['Bermain', 'Aplikasi &amp; Akun', 'Produk'], false);

        $this->post('/admin/kategori', ['nama' => 'Teknis', 'deskripsi' => 'Masalah teknis', 'urutan' => 40])
            ->assertRedirect('/admin/kategori')->assertSessionHas('status');
        $teknis = KategoriFaq::where('nama', 'Teknis')->firstOrFail();

        $this->post('/admin/kategori', ['nama' => 'Teknis', 'urutan' => 'x'])
            ->assertSessionHasErrors(['nama' => 'Kategori dengan nama ini sudah ada.', 'urutan' => 'Urutan harus berupa angka.']);

        $this->get("/admin/kategori/{$teknis->id}/edit")->assertOk()->assertSee('Masalah teknis');
        $this->put("/admin/kategori/{$teknis->id}", ['nama' => 'Teknis & Perangkat', 'urutan' => 5])->assertRedirect('/admin/kategori');
        $this->assertSame('Teknis & Perangkat', $teknis->refresh()->nama);

        // Hapus kategori berisi FAQ: FAQ tetap ada, kategorinya jadi kosong
        $bermain = KategoriFaq::where('nama', 'Bermain')->first();
        $this->delete("/admin/kategori/{$bermain->id}")
            ->assertRedirect('/admin/kategori')
            ->assertSessionHas('status', 'Kategori "Bermain" dihapus. 2 FAQ di dalamnya sekarang tanpa kategori.');
        $this->assertModelMissing($bermain);
        $this->assertSame(7, Faq::count());
        $this->assertSame(2, Faq::whereNull('kategori_faq_id')->count());
    }

    public function test_filter_faq_per_kategori_dan_pengelompokan_beranda(): void
    {
        $this->actingAs(User::factory()->create());
        $produk = KategoriFaq::where('nama', 'Produk')->first();

        $this->get('/admin/faq?kategori='.$produk->id)
            ->assertOk()
            ->assertSee('Untuk usia berapa permainan ini?')
            ->assertDontSee('Berapa orang yang bisa bermain?');

        $this->get('/')->assertSeeInOrder([
            '<h3 class="faq__group">Bermain</h3>', 'Berapa orang yang bisa bermain?',
            '<h3 class="faq__group">Aplikasi &amp; Akun</h3>', 'Apakah wajib menggunakan HP?',
            '<h3 class="faq__group">Produk</h3>', 'Di mana saya bisa mendapatkan boardgame ini?',
        ], false);
    }
}
