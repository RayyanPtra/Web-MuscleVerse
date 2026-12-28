<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\KategoriFaq;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * REST API website (/api): JSON, validasi, token Sanctum, dan relasi tabel.
 */
class RestApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['name' => 'Admin Uji', 'email' => 'admin@uji.test', 'password' => 'rahasia123']);
    }

    private function token(): string
    {
        $this->admin();

        return $this->postJson('/api/login', ['email' => 'admin@uji.test', 'password' => 'rahasia123'])
            ->assertOk()->json('token');
    }

    /** Lepas token & login yang tersimpan di antara request dalam satu tes. */
    private function sebagaiPublik(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withoutToken();
    }

    public function test_daftar_endpoint_dan_baca_publik(): void
    {
        $this->getJson('/api')->assertOk()->assertJsonPath('nama', 'Muscle Verse Website API');

        Faq::first()->update(['tampil' => false]); // yang disembunyikan tidak boleh terlihat publik
        $this->getJson('/api/faq')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonStructure(['data' => [['id', 'pertanyaan', 'jawaban', 'urutan', 'tampil', 'kategori' => ['id', 'nama']]], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.dibuat_oleh');

        $this->getJson('/api/faq/'.Faq::first()->id)->assertNotFound()->assertJson(['message' => 'Data atau endpoint tidak ditemukan.']);
        $this->getJson('/api/faq/99999')->assertNotFound();
        $this->getJson('/api/tidak-ada')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_filter_dan_validasi_query(): void
    {
        $bermain = KategoriFaq::where('nama', 'Bermain')->first();

        $this->getJson('/api/faq?kategori='.$bermain->id)->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/faq?cari=password')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pertanyaan', 'Saya lupa password akun, bagaimana?');
        $this->getJson('/api/faq?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 7);
        $this->getJson('/api/faq?per_page=500')->assertStatus(422)->assertJsonValidationErrors('per_page');
    }

    public function test_relasi_kategori_ke_faq(): void
    {
        $this->getJson('/api/kategori-faq')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Bermain')
            ->assertJsonPath('data.0.jumlah_faq', 2)
            ->assertJsonPath('data.1.jumlah_faq', 3);

        $produk = KategoriFaq::where('nama', 'Produk')->first();
        $this->getJson('/api/kategori-faq/'.$produk->id)
            ->assertOk()
            ->assertJsonCount(2, 'data.faq')
            ->assertJsonPath('data.faq.0.pertanyaan', 'Untuk usia berapa permainan ini?');
    }

    public function test_tulis_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/faq', ['pertanyaan' => 'X?', 'urutan' => 1])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Token tidak ada atau tidak valid. Login dulu lewat POST /api/login.']);
        $this->deleteJson('/api/faq/1')->assertUnauthorized();
        $this->putJson('/api/tim/1', [])->assertUnauthorized();
        $this->withToken('token-palsu')->getJson('/api/me')->assertUnauthorized();

        // tanpa header Accept JSON pun tetap dibalas JSON, bukan redirect ke halaman login
        $this->post('/api/faq')->assertUnauthorized()->assertJson(['message' => 'Token tidak ada atau tidak valid. Login dulu lewat POST /api/login.']);
        $this->assertSame(7, Faq::count());
    }

    public function test_login_salah_dan_validasi_login(): void
    {
        $this->admin();
        $this->postJson('/api/login', ['email' => 'admin@uji.test', 'password' => 'salah'])
            ->assertUnauthorized()->assertJson(['message' => 'Email atau password salah.']);
        $this->postJson('/api/login', ['email' => 'bukan-email'])
            ->assertStatus(422)->assertJsonValidationErrors(['email' => 'Format email tidak valid.', 'password' => 'Password wajib diisi.']);
    }

    public function test_crud_faq_lewat_api(): void
    {
        $token = $this->token();
        $bermain = KategoriFaq::where('nama', 'Bermain')->first();

        // Create
        $id = $this->withToken($token)->postJson('/api/faq', [
            'kategori_faq_id' => $bermain->id, 'pertanyaan' => 'Berapa lama satu permainan?', 'jawaban' => 'Sekitar 45 menit.', 'urutan' => 5,
        ])->assertCreated()
            ->assertJsonPath('message', 'FAQ berhasil ditambahkan.')
            ->assertJsonPath('data.kategori.nama', 'Bermain')
            ->assertJsonPath('data.dibuat_oleh', 'Admin Uji')
            ->assertJsonPath('data.tampil', true)
            ->json('data.id');

        // Validasi (422, pesan bahasa Indonesia)
        $this->withToken($token)->postJson('/api/faq', ['pertanyaan' => str_repeat('a', 201), 'urutan' => 'abc', 'kategori_faq_id' => 999, 'tampil' => 'mungkin'])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'pertanyaan' => 'Pertanyaan maksimal 200 karakter.',
                'urutan' => 'Urutan harus berupa angka.',
                'kategori_faq_id' => 'Kategori yang dipilih tidak ditemukan.',
                'tampil' => 'Tampil harus true atau false.',
            ]);

        // Read
        $this->getJson('/api/faq/'.$id)->assertOk()->assertJsonPath('data.jawaban', 'Sekitar 45 menit.');

        // Update sebagian (PATCH) & penuh (PUT)
        $this->withToken($token)->patchJson('/api/faq/'.$id, ['tampil' => false])
            ->assertOk()->assertJsonPath('data.tampil', false)->assertJsonPath('data.pertanyaan', 'Berapa lama satu permainan?');
        $this->sebagaiPublik()->getJson('/api/faq/'.$id)->assertNotFound();       // publik tidak melihat
        $this->withToken($token)->getJson('/api/faq/'.$id)->assertOk();           // admin tetap melihat
        $this->withToken($token)->putJson('/api/faq/'.$id, ['jawaban' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors(['pertanyaan', 'urutan']); // PUT wajib lengkap

        // Delete
        $this->withToken($token)->deleteJson('/api/faq/'.$id)->assertOk()->assertJson(['message' => 'FAQ "Berapa lama satu permainan?" berhasil dihapus.']);
        $this->assertDatabaseMissing('faqs', ['id' => $id]);
        $this->withToken($token)->deleteJson('/api/faq/'.$id)->assertNotFound();
    }

    public function test_crud_kategori_dan_hapus_kategori_tidak_menghapus_faq(): void
    {
        $token = $this->token();

        $id = $this->withToken($token)->postJson('/api/kategori-faq', ['nama' => 'Teknis', 'urutan' => 40])
            ->assertCreated()->json('data.id');
        $this->withToken($token)->postJson('/api/kategori-faq', ['nama' => 'Teknis', 'urutan' => 50])
            ->assertStatus(422)->assertJsonValidationErrors(['nama' => 'Kategori dengan nama ini sudah ada.']);
        $this->withToken($token)->patchJson('/api/kategori-faq/'.$id, ['nama' => 'Teknis'])->assertOk(); // nama sendiri boleh

        $bermain = KategoriFaq::where('nama', 'Bermain')->first();
        $this->withToken($token)->deleteJson('/api/kategori-faq/'.$bermain->id)
            ->assertOk()->assertJsonPath('faq_tanpa_kategori', 2);
        $this->assertSame(7, Faq::count());
        $this->assertSame(2, Faq::whereNull('kategori_faq_id')->count());
    }

    public function test_crud_tim_lewat_api_dan_logout(): void
    {
        TeamMember::query()->delete();   // mulai dari tabel kosong (migration mengisi anggota tim asli)
        $token = $this->token();

        $id = $this->withToken($token)->postJson('/api/tim', ['nama' => 'Rani', 'peran' => 'Programmer', 'nim' => '123', 'urutan' => 1])
            ->assertCreated()->assertJsonPath('data.dibuat_oleh', 'Admin Uji')->json('data.id');
        $this->getJson('/api/tim')->assertOk()->assertJsonPath('data.0.nama', 'Rani');
        $this->withToken($token)->patchJson('/api/tim/'.$id, ['peran' => 'Desainer'])->assertOk()->assertJsonPath('data.peran', 'Desainer');
        $this->withToken($token)->postJson('/api/tim', [])->assertStatus(422)->assertJsonValidationErrors(['nama', 'peran', 'urutan']);
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.jumlah_anggota_tim_dibuat', 1);
        $this->withToken($token)->deleteJson('/api/tim/'.$id)->assertOk();
        $this->assertSame(0, TeamMember::count());

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->sebagaiPublik();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }
}
