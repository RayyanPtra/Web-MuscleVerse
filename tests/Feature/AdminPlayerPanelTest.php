<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Halaman Pemain di panel admin. API asli diganti tiruan (Http::fake),
 * jadi tes ini tidak pernah menyentuh akun pemain sungguhan.
 */
class AdminPlayerPanelTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api.test/api';
    private const KEY = 'kunci-tes';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.muscleverse_api.url' => self::API, 'services.muscleverse_api.admin_key' => self::KEY]);
        Http::preventStrayRequests();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->actingAs(User::factory()->create());
    }

    private function rani(array $extra = []): array
    {
        return $extra + ['id' => 12, 'username' => 'rani', 'display_name' => 'Rani', 'dibuat' => '2026-12-02T08:00:00+00:00', 'diperbarui' => null];
    }

    public function test_halaman_pemain_wajib_login_admin(): void
    {
        auth()->logout();
        Http::fake();
        $this->get('/admin/pemain')->assertRedirect('/admin/masuk');
        $this->delete('/admin/pemain/12')->assertRedirect('/admin/masuk');
        Http::assertNothingSent();
    }

    public function test_daftar_dan_cari_pemain_dengan_kunci_admin(): void
    {
        Http::fake([self::API.'/admin/players*' => Http::response([
            'data' => [$this->rani(), ['id' => 9, 'username' => 'budi', 'display_name' => 'Budi', 'dibuat' => null]],
            'meta' => ['halaman' => 2, 'halaman_terakhir' => 3, 'per_halaman' => 20, 'total' => 45],
        ])]);

        $this->get('/admin/pemain?cari=ra&page=2')
            ->assertOk()
            ->assertSeeInOrder(['45 pemain', 'Rani', '@rani', '2 Des 2026', 'Budi'])
            ->assertSee('Halaman 2 dari 3')
            ->assertDontSee(self::KEY); // kunci tidak pernah sampai ke browser

        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && $r->url() === self::API.'/admin/players?cari=ra&page=2'
            && $r->header('X-Admin-Key') === [self::KEY]
            && $r->hasHeader('Accept', 'application/json'));
    }

    public function test_pesan_jelas_bila_kunci_salah_belum_diatur_atau_server_mati(): void
    {
        Http::fake([self::API.'/admin/players*' => Http::response(['message' => 'Kunci admin tidak valid.'], 401)]);
        $this->get('/admin/pemain')->assertOk()->assertSee('Kunci admin API ditolak server');

        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->get('/admin/pemain')->assertOk()->assertSee('tidak dapat dihubungi');

        config(['services.muscleverse_api.admin_key' => null]);
        $this->get('/admin/pemain')->assertOk()->assertSee('MUSCLEVERSE_ADMIN_KEY');
    }

    public function test_ubah_data_pemain(): void
    {
        Http::fake([
            self::API.'/admin/players/12' => Http::sequence()
                ->push(['message' => 'Data pemain diperbarui.', 'user' => $this->rani(['username' => 'rani_p', 'display_name' => 'Rani Putri'])])
                ->push(['user' => $this->rani(['username' => 'rani_p', 'display_name' => 'Rani Putri'])]),
        ]);

        $this->put('/admin/pemain/12', ['username' => 'rani_p', 'display_name' => 'Rani Putri'])
            ->assertRedirect('/admin/pemain/12')->assertSessionHas('status');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === self::API.'/admin/players/12'
            && $r['username'] === 'rani_p' && $r['display_name'] === 'Rani Putri' && $r->header('X-Admin-Key') === [self::KEY]);

        $this->get('/admin/pemain/12')->assertOk()->assertSee('Rani Putri')->assertSee('value="rani_p"', false);
    }

    public function test_error_validasi_dari_api_tampil_di_kolom(): void
    {
        Http::fake([self::API.'/admin/players/12' => Http::response([
            'message' => 'The given data was invalid.',
            'errors' => ['username' => ['Username sudah dipakai pemain lain.']],
        ], 422)]);

        $this->from('/admin/pemain/12')->put('/admin/pemain/12', ['username' => 'budi', 'display_name' => 'Rani'])
            ->assertRedirect('/admin/pemain/12')
            ->assertSessionHasErrorsIn('data', ['username' => 'Username sudah dipakai pemain lain.']);
    }

    public function test_validasi_lokal_tidak_memanggil_api(): void
    {
        Http::fake();
        $this->put('/admin/pemain/12', ['username' => 'a b', 'display_name' => ''])
            ->assertSessionHasErrorsIn('data', ['username', 'display_name']);
        $this->put('/admin/pemain/12/password', ['password' => '123', 'password_confirmation' => '123'])
            ->assertSessionHasErrorsIn('password', ['password' => 'Password baru minimal 6 karakter.']);
        $this->put('/admin/pemain/12/password', ['password' => 'baru123', 'password_confirmation' => 'beda123'])
            ->assertSessionHasErrorsIn('password', ['password' => 'Konfirmasi password tidak sama.']);
        Http::assertNothingSent();
    }

    public function test_reset_password(): void
    {
        Http::fake([self::API.'/admin/players/12/password' => Http::response(['message' => 'Password pemain berhasil direset.'])]);

        $this->put('/admin/pemain/12/password', ['password' => 'baru123', 'password_confirmation' => 'baru123'])
            ->assertRedirect('/admin/pemain/12')
            ->assertSessionHas('status', 'Password berhasil direset. Pemain harus masuk ulang dengan password baru.');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['password'] === 'baru123' && $r['password_confirmation'] === 'baru123');
    }

    public function test_hapus_pemain_dan_peringatan_konfirmasi(): void
    {
        Http::fake([
            self::API.'/admin/players/12' => Http::sequence()
                ->push(['user' => $this->rani()])
                ->push(['message' => 'Akun rani sudah dihapus.']),
        ]);

        $this->get('/admin/pemain/12')->assertOk()
            ->assertSee('data-confirm', false)
            ->assertSee('Room yang dia buat (sebagai host) juga hilang');

        $this->delete('/admin/pemain/12')
            ->assertRedirect('/admin/pemain')->assertSessionHas('status', 'Akun rani sudah dihapus.');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && $r->url() === self::API.'/admin/players/12');
    }

    public function test_pemain_tidak_ditemukan(): void
    {
        Http::fake([self::API.'/admin/players/999' => Http::response(['message' => 'Pemain tidak ditemukan.'], 404)]);

        $this->get('/admin/pemain/999')->assertRedirect('/admin/pemain')
            ->assertSessionHasErrors(['api' => 'Pemain tidak ditemukan. Mungkin sudah dihapus.']);
    }
}
