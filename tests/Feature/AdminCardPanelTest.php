<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Halaman Kartu di panel admin (API tiruan, kartu asli tidak tersentuh).
 */
class AdminCardPanelTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api.test/api';
    private const KEY = 'kunci-tes';

    private const FULL = "Apa itu otot skeletal?: Otot skeletal melekat pada tulang.\n\nStruktur otot: otot → fasikulus → serabut otot → miofibril → miofilamen.\n\nSarkomer: unit kontraksi terkecil.";

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.muscleverse_api.url' => self::API, 'services.muscleverse_api.admin_key' => self::KEY, 'services.muscleverse_api.host' => null]);
        Http::preventStrayRequests();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->actingAs(User::factory()->create());
    }

    private function card(array $extra = []): array
    {
        return $extra + [
            'id' => 1, 'kode' => 'MT-L1-01', 'tipe' => 'materi', 'level' => 1, 'judul' => 'Muscle Foundation',
            'konten' => self::FULL, 'aktif' => true, 'model_3d' => 'OtotBertingkat', 'fokus_3d' => 'Lv1_Otot',
            'diperbarui' => '2026-12-08T12:45:44+00:00',
        ];
    }

    public function test_daftar_kartu_dengan_filter(): void
    {
        Http::fake([self::API.'/admin/cards*' => Http::response([
            'data' => [
                $this->card(['konten' => mb_substr(self::FULL, 0, 120)]),
                ['id' => 53, 'kode' => 'KJ-L1-01', 'tipe' => 'kejadian', 'level' => 1, 'judul' => 'Kondisi Tubuh', 'konten' => 'Kondisi tubuhmu memengaruhi energi otot.', 'aktif' => false],
            ],
            'meta' => ['halaman' => 1, 'halaman_terakhir' => 3, 'per_halaman' => 20, 'total' => 58],
        ])]);

        $this->get('/admin/kartu?cari=L1&tipe=materi&level=1&aktif=1')
            ->assertOk()
            ->assertSeeInOrder(['58 kartu', 'MT-L1-01', 'Muscle Foundation', 'Materi', 'Aktif', 'KJ-L1-01', 'Kejadian', 'Nonaktif'])
            ->assertSee('Halaman 1 dari 3')
            ->assertDontSee(self::KEY);

        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && $r->url() === self::API.'/admin/cards?cari=L1&tipe=materi&level=1&aktif=1'
            && $r->header('X-Admin-Key') === [self::KEY]);

        $this->get('/admin/kartu?tipe=sembarang')->assertSessionHasErrors('tipe');
    }

    public function test_form_ubah_memakai_isi_lengkap_dari_detail(): void
    {
        Http::fake([self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card()])]);

        $this->get('/admin/kartu/1')
            ->assertOk()
            ->assertSee('MT-L1-01')
            ->assertSee('Sarkomer: unit kontraksi terkecil.')   // bagian akhir isi lengkap (lewat 120 karakter)
            ->assertSee('data-pages', false)
            ->assertSee('data-confirm-deactivate', false);

        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->url() === self::API.'/admin/cards/1');
    }

    public function test_simpan_kartu_mempertahankan_baris_kosong_dan_hanya_kirim_yang_berubah(): void
    {
        Http::fake([self::API.'/admin/cards/1' => Http::sequence()
            ->push(['kartu' => $this->card(['konten' => 'Lama: isi lama'])])              // GET data terbaru
            ->push(['message' => 'Kartu diperbarui.', 'kartu' => $this->card(['aktif' => false])])]); // PUT

        $fromBrowser = str_replace("\n", "\r\n", self::FULL); // textarea di Windows mengirim \r\n
        $this->put('/admin/kartu/1', ['judul' => 'Muscle Foundation', 'konten' => $fromBrowser]) // tanpa 'aktif' = dinonaktifkan
            ->assertRedirect('/admin/kartu/1')
            ->assertSessionHas('status', 'MT-L1-01 disimpan. Perubahan langsung berlaku saat kartu dipindai.');

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT'
            && $r->url() === self::API.'/admin/cards/1'
            && ! array_key_exists('judul', $r->data())   // judul tidak berubah -> tidak dikirim
            && $r['konten'] === self::FULL
            && substr_count($r['konten'], "\n\n") === 2
            && $r['aktif'] === false);
    }

    public function test_tanpa_perubahan_tidak_mengirim_put(): void
    {
        Http::fake([self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card()])]);

        $this->put('/admin/kartu/1', ['judul' => 'Muscle Foundation', 'konten' => str_replace("\n", "\r\n", self::FULL), 'aktif' => '1'])
            ->assertRedirect('/admin/kartu/1')
            ->assertSessionHas('status', 'Tidak ada perubahan, jadi tidak ada yang dikirim ke server.');

        Http::assertNotSent(fn (Request $r) => $r->method() === 'PUT');
    }

    public function test_aktifkan_kartu_dan_isi_kosong_untuk_tantangan(): void
    {
        Http::fake([self::API.'/admin/cards/7' => Http::sequence()
            ->push(['kartu' => $this->card(['id' => 7, 'kode' => 'TT-L1-05', 'judul' => 'Unit kontraksi', 'konten' => 'Teks lama', 'aktif' => false])])
            ->push(['kartu' => $this->card(['id' => 7, 'kode' => 'TT-L1-05', 'konten' => null])])]);

        $this->put('/admin/kartu/7', ['judul' => 'Unit kontraksi', 'konten' => '', 'aktif' => '1'])->assertRedirect('/admin/kartu/7');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['aktif'] === true
            && array_key_exists('konten', $r->data()) && $r['konten'] === null
            && ! array_key_exists('judul', $r->data()));
    }

    public function test_isi_kartu_maksimal_5000_karakter_dan_tipe_recovery_battle(): void
    {
        Http::fake();
        $this->put('/admin/kartu/1', ['judul' => 'x', 'konten' => str_repeat('a', 5001)])
            ->assertSessionHasErrors(['konten' => 'Isi kartu maksimal 5000 karakter.']);
        Http::assertNothingSent();

        Http::fake([self::API.'/admin/cards*' => Http::response(['data' => [], 'meta' => ['total' => 0]])]);
        $this->get('/admin/kartu?tipe=battle')->assertOk()->assertSee('<option value="recovery"', false);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'tipe=battle'));
    }

    public function test_form_materi_punya_pratinjau_halaman(): void
    {
        Http::fake([self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card()])]);

        $this->get('/admin/kartu/1')->assertOk()
            ->assertSee('data-page-preview', false)
            ->assertSee('maxlength="5000"', false);
    }

    public function test_error_dari_api(): void
    {
        Http::fake([
            self::API.'/admin/cards/1' => Http::sequence()
                ->push(['kartu' => $this->card()])
                ->push(['message' => 'Invalid', 'errors' => ['judul' => ['Judul maksimal 100 karakter.']]], 422),
            self::API.'/admin/cards/999' => Http::response(['message' => 'Kartu tidak ditemukan.'], 404),
        ]);

        $this->from('/admin/kartu/1')->put('/admin/kartu/1', ['judul' => str_repeat('a', 120), 'konten' => 'x', 'aktif' => '1'])
            ->assertRedirect('/admin/kartu/1')
            ->assertSessionHasErrors(['judul' => 'Judul maksimal 100 karakter.']);

        $this->get('/admin/kartu/999')->assertRedirect('/admin/kartu')->assertSessionHasErrors(['api' => 'Kartu tidak ditemukan.']);

        Http::fake();
        $this->put('/admin/kartu/1', ['judul' => ''])->assertSessionHasErrors(['judul' => 'Judul wajib diisi.']);
    }

    public function test_header_host_bila_memanggil_lewat_127_0_0_1(): void
    {
        config(['services.muscleverse_api.url' => 'http://127.0.0.1/api', 'services.muscleverse_api.host' => 'kelompok4.contoh.test']);
        Http::fake(['http://127.0.0.1/api/admin/cards*' => Http::response(['data' => [], 'meta' => ['total' => 0]])]);

        $this->get('/admin/kartu')->assertOk();
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://127.0.0.1/api/admin/cards')
            && $r->header('Host') === ['kelompok4.contoh.test']);
    }

    public function test_halaman_kartu_wajib_login_admin(): void
    {
        auth()->logout();
        Http::fake();
        $this->get('/admin/kartu')->assertRedirect('/admin/masuk');
        $this->put('/admin/kartu/1', ['judul' => 'x'])->assertRedirect('/admin/masuk');
        $this->delete('/admin/kartu/1/halaman/2', ['judul_halaman' => 'x'])->assertRedirect('/admin/masuk');
        $this->delete('/admin/kartu/1/isi')->assertRedirect('/admin/masuk');
        Http::assertNothingSent();
    }

    public function test_daftar_halaman_materi_tampil_dengan_tombol_hapus(): void
    {
        Http::fake([self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card()])]);

        $this->get('/admin/kartu/1')->assertOk()
            ->assertSee('Halaman materi (3)')
            ->assertSeeInOrder(['Apa itu otot skeletal?', 'Struktur otot', 'Sarkomer'])
            ->assertSee('/admin/kartu/1/halaman/2', false);
    }

    public function test_hapus_satu_halaman_materi_memakai_isi_terbaru_dari_server(): void
    {
        Http::fake([
            self::API.'/admin/cards/1' => Http::sequence()
                ->push(['kartu' => $this->card(['aktif' => false])])   // GET detail terbaru
                ->push(['message' => 'ok', 'kartu' => $this->card()]),   // PUT
        ]);

        $this->delete('/admin/kartu/1/halaman/2', ['judul_halaman' => 'Struktur otot'])
            ->assertRedirect('/admin/kartu/1')
            ->assertSessionHas('status', 'Halaman "Struktur otot" dihapus dari MT-L1-01.');

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT'
            && $r['konten'] === "Apa itu otot skeletal?: Otot skeletal melekat pada tulang.\n\nSarkomer: unit kontraksi terkecil."
            && array_keys($r->data()) === ['konten']); // judul & status aktif tidak ikut dikirim
    }

    public function test_hapus_halaman_ditolak_bila_isi_sudah_berubah_atau_tinggal_satu(): void
    {
        Http::fake([self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card()])]);
        $this->delete('/admin/kartu/1/halaman/2', ['judul_halaman' => 'Judul lama'])
            ->assertSessionHasErrors(['api' => 'Isi kartu sudah berubah sejak halaman ini dibuka. Periksa lagi lalu ulangi.']);

        Http::fake([self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card(['konten' => 'Satu-satunya: halaman'])])]);
        $this->delete('/admin/kartu/1/halaman/1', ['judul_halaman' => 'Satu-satunya'])
            ->assertSessionHasErrors('api');

        Http::assertNotSent(fn (Request $r) => $r->method() === 'PUT');
    }

    public function test_kosongkan_isi_kartu_non_materi(): void
    {
        $kj = ['id' => 53, 'kode' => 'KJ-L1-01', 'tipe' => 'kejadian', 'judul' => 'Kondisi Tubuh', 'konten' => 'Kondisi tubuhmu memengaruhi energi otot.'];
        Http::fake([
            self::API.'/admin/cards/53' => Http::sequence()->push(['kartu' => $this->card($kj)])->push(['kartu' => $this->card($kj + ['konten' => null])]),
            self::API.'/admin/cards/1' => Http::response(['kartu' => $this->card()]),
        ]);

        $this->delete('/admin/kartu/53/isi')->assertRedirect('/admin/kartu/53')->assertSessionHas('status', 'Isi KJ-L1-01 dikosongkan.');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === self::API.'/admin/cards/53'
            && $r['konten'] === null && array_keys($r->data()) === ['konten']);

        // Kartu materi tidak boleh dikosongkan
        $this->delete('/admin/kartu/1/isi')->assertSessionHasErrors('api');
        Http::assertNotSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === self::API.'/admin/cards/1');
    }
}
