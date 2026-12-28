<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\KategoriFaq;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['name' => 'Admin K4', 'email' => 'admin@contoh.test', 'password' => 'rahasia123']);
    }

    public function test_panel_admin_wajib_login_dan_terpisah_dari_login_pemain(): void
    {
        $this->get('/admin')->assertRedirect('/admin/masuk');
        $this->get('/admin/faq')->assertRedirect('/admin/masuk');
        $this->delete('/admin/faq/1')->assertRedirect('/admin/masuk');

        // Sesi pemain (API) tidak memberi akses admin
        $this->withSession(['player' => ['username' => 'pemain1', 'display_name' => 'Pemain 1', 'token' => 't']])
            ->get('/admin')->assertRedirect('/admin/masuk');
    }

    public function test_login_admin(): void
    {
        $this->admin();

        $this->post('/admin/masuk', ['email' => 'admin@contoh.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau password admin salah.']);
        $this->assertGuest();

        $this->post('/admin/masuk', ['email' => 'admin@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect('/admin');
        $this->assertAuthenticated();

        $this->get('/admin')->assertOk()->assertSee('Pertanyaan FAQ')->assertSee('7');
        $this->get('/admin/masuk')->assertRedirect('/admin');

        $this->post('/admin/keluar')->assertRedirect('/admin/masuk');
        $this->assertGuest();
    }

    public function test_faq_bawaan_tampil_di_beranda(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Berapa orang yang bisa bermain?')
            ->assertSee('Muscle Verse dimainkan oleh 2 sampai 4 pemain dalam satu room.');
        $this->assertSame(7, Faq::count());
    }

    public function test_crud_faq(): void
    {
        $this->actingAs($admin = $this->admin());
        $bermain = KategoriFaq::where('nama', 'Bermain')->firstOrFail();

        // Create
        $this->get('/admin/faq/create')->assertOk()->assertSee('Tanpa kategori');
        $this->post('/admin/faq', ['kategori_faq_id' => $bermain->id, 'pertanyaan' => 'Berapa lama satu permainan?','jawaban' => "Sekitar 45 menit.\nBisa dilanjutkan.", 'urutan' => 5, 'tampil' => '1'])
            ->assertRedirect('/admin/faq')->assertSessionHas('status');
        $faq = Faq::where('pertanyaan', 'Berapa lama satu permainan?')->firstOrFail();
        $this->assertTrue($faq->kategori->is($bermain));       // relasi belongsTo kategori
        $this->assertTrue($faq->pembuat->is($admin));         // relasi belongsTo admin pembuat
        $this->assertTrue($bermain->faqs->contains($faq));    // relasi hasMany
        $this->get('/admin/faq')->assertSee('Ditambahkan oleh '.$admin->name);
        $this->get('/')->assertSeeInOrder(['Berapa lama satu permainan?', 'Sekitar 45 menit.<br />', 'Berapa orang yang bisa bermain?'], false);

        // Update (sembunyikan)
        $this->get("/admin/faq/{$faq->id}/edit")->assertOk()->assertSee('Sekitar 45 menit.');
        $this->put("/admin/faq/{$faq->id}", ['pertanyaan' => 'Berapa lama bermain?', 'jawaban' => '<script>x</script>', 'urutan' => 5])
            ->assertRedirect('/admin/faq');
        $faq->refresh();
        $this->assertSame('Berapa lama bermain?', $faq->pertanyaan);
        $this->assertFalse($faq->tampil);
        $this->get('/')->assertDontSee('<summary>Berapa lama bermain?</summary>', false);

        $this->put("/admin/faq/{$faq->id}", ['pertanyaan' => 'Berapa lama bermain?', 'jawaban' => '<script>x</script>', 'urutan' => 5, 'tampil' => '1']);
        $this->get('/')->assertSee('&lt;script&gt;x&lt;/script&gt;', false)->assertDontSee('<script>x</script>', false);

        // Validasi
        $this->post('/admin/faq', ['pertanyaan' => '', 'urutan' => 'abc', 'kategori_faq_id' => 999])
            ->assertSessionHasErrors([
                'pertanyaan' => 'Pertanyaan wajib diisi.',
                'urutan' => 'Urutan harus berupa angka.',
                'kategori_faq_id' => 'Kategori yang dipilih tidak ditemukan.',
            ]);

        // Delete
        $this->delete("/admin/faq/{$faq->id}")->assertRedirect('/admin/faq');
        $this->assertModelMissing($faq);
    }

    public function test_crud_anggota_tim(): void
    {
        TeamMember::query()->delete();   // mulai dari tabel kosong (migration mengisi anggota tim asli)
        $this->actingAs($this->admin());

        $this->get('/')->assertSee('anggota tim menyusul')->assertSee('Nama Anggota');

        $this->post('/admin/tim', ['nama' => 'Rani Putri', 'peran' => 'Desain kartu', 'nim' => '1301220001', 'urutan' => 10])
            ->assertRedirect('/admin/tim');
        $this->post('/admin/tim', ['nama' => 'Budi', 'peran' => 'Programmer', 'urutan' => 5]);
        $rani = TeamMember::where('nama', 'Rani Putri')->firstOrFail();

        $this->get('/admin/tim')->assertOk()->assertSeeInOrder(['Budi', 'Rani Putri']);
        $this->get('/')->assertSeeInOrder(['Budi', 'Programmer', 'Rani Putri', 'Desain kartu', '1301220001'])
            ->assertDontSee('Nama Anggota');

        $this->put("/admin/tim/{$rani->id}", ['nama' => 'Rani P.', 'peran' => 'Ketua tim', 'nim' => '', 'urutan' => 1])
            ->assertRedirect('/admin/tim');
        $this->assertSame('Ketua tim', $rani->refresh()->peran);
        $this->assertNull($rani->nim);

        $this->post('/admin/tim', ['nama' => '', 'peran' => '', 'urutan' => 1])->assertSessionHasErrors(['nama', 'peran']);

        $this->delete("/admin/tim/{$rani->id}")->assertRedirect('/admin/tim');
        $this->assertModelMissing($rani);
        $this->get('/')->assertDontSee('<h3>Rani P.</h3>', false);
    }
}
