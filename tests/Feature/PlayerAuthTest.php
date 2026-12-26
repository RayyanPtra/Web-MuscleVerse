<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Login & register lewat API Muscle Verse (API asli diganti tiruan dengan Http::fake).
 */
class PlayerAuthTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://api.test/api';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.muscleverse_api.url' => self::API]);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
        Http::preventStrayRequests(); // jangan pernah memanggil server sungguhan
    }

    /** Respons tiruan endpoint progres. */
    private function fakeProgress(array $overrides = []): array
    {
        return array_merge([
            self::API.'/me' => Http::response(['data' => ['username' => 'rani_otot', 'display_name' => 'Rani', 'total_score' => 1250]]),
            self::API.'/rooms/active' => Http::response(['data' => [
                ['room_code' => 'MV-4821', 'level' => 2, 'players_count' => 3, 'atp' => 6, 'status' => 'Aktif'],
            ]]),
            self::API.'/levels' => Http::response(['data' => [
                ['level' => 1, 'title' => 'Struktur Otot', 'unlocked' => true, 'atp' => 6],
                ['level' => 2, 'title' => 'Kontraksi Otot', 'unlocked' => false],
            ]]),
            self::API.'/library' => Http::response(['unlocked' => 12, 'total' => 30, 'data' => [
                ['title' => 'Otot rangka', 'type' => 'Pengetahuan', 'unlocked' => true],
                ['title' => 'Kelelahan otot', 'type' => 'Kejadian', 'unlocked' => true],
            ]]),
        ], $overrides);
    }

    public function test_halaman_masuk_dan_daftar_tampil(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Lupa password?');
        $this->get('/daftar')->assertOk()->assertSee('Nama tampilan');
    }

    public function test_login_berhasil_menyimpan_session_dan_mengirim_data_yang_benar(): void
    {
        Http::fake($this->fakeProgress([
            self::API.'/auth/login' => Http::response([
                'message' => 'Login berhasil',
                'token' => '1|abc',
                'user' => ['id' => 7, 'username' => 'rani_otot', 'display_name' => 'Rani'],
            ]),
        ]));

        $this->post('/masuk', ['username' => 'rani_otot', 'password' => 'rahasia1'])
            ->assertRedirect('/akun')
            ->assertSessionHas('player.token', '1|abc')
            ->assertSessionHas('player.display_name', 'Rani');

        Http::assertSent(fn (Request $r) => $r->url() === self::API.'/auth/login'
            && $r['username'] === 'rani_otot' && $r['password'] === 'rahasia1'
            && $r->hasHeader('Accept', 'application/json'));

        $this->get('/akun')->assertOk()->assertSee('Rani')->assertSee('@rani_otot');
        $this->get('/')->assertOk()->assertSee('nav__player', false);
    }

    public function test_login_berhasil_dengan_format_data_bersarang(): void
    {
        Http::fake([
            self::API.'/auth/login' => Http::response([
                'success' => true,
                'data' => ['access_token' => 'xyz', 'user' => ['username' => 'dimas', 'display_name' => 'Dimas']],
            ]),
        ]);

        $this->post('/masuk', ['username' => 'dimas', 'password' => 'rahasia1'])
            ->assertSessionHas('player.token', 'xyz')
            ->assertSessionHas('player.display_name', 'Dimas');
    }

    public function test_login_salah_menampilkan_pesan_dari_api(): void
    {
        Http::fake([self::API.'/auth/login' => Http::response(['message' => 'Username atau password salah.'], 401)]);

        $this->from('/masuk')->post('/masuk', ['username' => 'rani_otot', 'password' => 'salah123'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['username' => 'Username atau password salah.'])
            ->assertSessionMissing('player');
    }

    public function test_validasi_lokal_tidak_memanggil_api(): void
    {
        Http::fake();

        $this->from('/daftar')->post('/daftar', [
            'display_name' => '', 'username' => 'nama spasi', 'password' => '123', 'password_confirmation' => '999',
        ])->assertSessionHasErrors(['display_name', 'username', 'password']);

        Http::assertNothingSent();
    }

    public function test_register_lalu_otomatis_masuk_bila_register_tidak_memberi_token(): void
    {
        Http::fake([
            self::API.'/auth/register' => Http::response(['message' => 'Registrasi berhasil'], 201),
            self::API.'/auth/login' => Http::response(['token' => 'tok-baru', 'user' => ['username' => 'budi_k4', 'display_name' => 'Budi']]),
        ]);

        $this->post('/daftar', [
            'display_name' => 'Budi', 'username' => 'budi_k4', 'password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
        ])->assertRedirect('/akun')->assertSessionHas('player.token', 'tok-baru');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/auth/register')
            && $r['display_name'] === 'Budi' && $r['username'] === 'budi_k4');
        Http::assertSentCount(2);
    }

    public function test_register_ditolak_api_memasang_error_di_field(): void
    {
        Http::fake([
            self::API.'/auth/register' => Http::response([
                'message' => 'The username has already been taken.',
                'errors' => ['username' => ['Username sudah dipakai.']],
            ], 422),
        ]);

        $this->from('/daftar')->post('/daftar', [
            'display_name' => 'Rani', 'username' => 'rani_otot', 'password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
        ])->assertRedirect('/daftar')
            ->assertSessionHasErrors(['username' => 'Username sudah dipakai.'])
            ->assertSessionHasInput('display_name', 'Rani')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_server_tidak_bisa_dihubungi(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->from('/masuk')->post('/masuk', ['username' => 'rani_otot', 'password' => 'rahasia1'])
            ->assertSessionHasErrors('api');
    }

    public function test_progres_tampil_dengan_token_milik_pemain_itu_sendiri(): void
    {
        Http::fake($this->fakeProgress());

        $this->withSession(['player' => ['username' => 'rani_otot', 'display_name' => 'Rani', 'token' => 'token-rani']])
            ->get('/akun')
            ->assertOk()
            ->assertSee('MV-4821')
            ->assertSee('Struktur Otot')
            ->assertSee('Kontraksi Otot')
            ->assertSee('Otot rangka')
            ->assertSee('12 / 30')
            ->assertSee('1250');

        Http::assertSentCount(4);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer token-rani'));
        Http::assertNotSent(fn (Request $r) => ! $r->hasHeader('Authorization', 'Bearer token-rani'));
    }

    public function test_token_kedaluwarsa_diminta_masuk_ulang(): void
    {
        Http::fake($this->fakeProgress([self::API.'/me' => Http::response(['message' => 'Unauthenticated.'], 401)]));

        $this->withSession(['player' => ['username' => 'rani_otot', 'display_name' => 'Rani', 'token' => 'lama']])
            ->get('/akun')
            ->assertRedirect('/masuk')
            ->assertSessionMissing('player');
    }

    public function test_satu_endpoint_error_halaman_tetap_tampil(): void
    {
        Http::fake($this->fakeProgress([self::API.'/levels' => Http::response(['message' => 'Server Error'], 500)]));

        $this->withSession(['player' => ['username' => 'rani_otot', 'display_name' => 'Rani', 'token' => 't']])
            ->get('/akun')
            ->assertOk()
            ->assertSee('Server sedang bermasalah (kode 500)')
            ->assertSee('MV-4821');
    }

    public function test_pustaka_format_per_level_dari_api(): void
    {
        Http::fake($this->fakeProgress([self::API.'/library' => Http::response(['level' => [
            ['urutan' => 1, 'nama' => 'Struktur Otot', 'jumlah_dibuka' => 2, 'jumlah_total' => 52, 'kartu' => [
                ['kode' => 'PG-L1-02', 'tipe' => 'pengetahuan', 'judul' => 'Menjaga postur', 'konten' => 'Otot skeletal membantu <postur>.', 'dibuka' => true, 'dibuka_at' => '2026-12-04T01:22:48+00:00'],
                ['kode' => 'PG-L1-03', 'tipe' => 'pengetahuan', 'judul' => 'Tiga jenis otot', 'dibuka' => false],
                ['kode' => 'TT-L1-05', 'tipe' => 'tantangan', 'judul' => 'Unit kontraksi', 'konten' => null, 'dibuka' => true, 'status' => 'belum_tepat', 'percobaan' => 1,
                    'soal' => ['id' => 89, 'teks' => 'Apa unit kontraksi terkecil?', 'tingkat' => 'mudah', 'opsi' => [['kode' => 'A', 'teks' => 'Miofibril'], ['kode' => 'C', 'teks' => 'Sarkomer']]]],
            ]],
            ['urutan' => 2, 'nama' => 'Kontraksi Otot', 'jumlah_dibuka' => 0, 'jumlah_total' => 1, 'kartu' => [
                ['kode' => 'MT-L2-01', 'tipe' => 'materi', 'judul' => 'Proses Kontraksi Otot', 'dibuka' => false],
            ]],
        ]])]));

        $this->withSession(['player' => ['username' => 'pemain1', 'display_name' => 'Pemain 1', 'token' => 't']])
            ->get('/akun')
            ->assertOk()
            ->assertSee('Dibuka <b>2 / 53</b>', false)
            ->assertSeeInOrder(['Struktur Otot', '2 / 52', 'Pengetahuan', 'Menjaga postur', 'Tiga jenis otot', 'Tantangan', 'Unit kontraksi', 'Coba lagi'])
            ->assertSee('Otot skeletal membantu &lt;postur&gt;.', false)
            ->assertSee('C. Sarkomer')
            ->assertSee('4 Des 2026')
            ->assertSee('Proses Kontraksi Otot')
            ->assertDontSee('Belum ada kartu yang dibuka. Scan kartu');
    }

    public function test_room_level_dan_profil_format_api(): void
    {
        $res = fn ($atp, $ca, $glu) => [
            ['kode' => 'ATP', 'nama' => 'ATP', 'warna' => '#FFC53D', 'jumlah' => $atp],
            ['kode' => 'CA', 'nama' => 'Ion Ca²⁺', 'warna' => 'red;background:url(x)', 'jumlah' => $ca],
            ['kode' => 'GLUKOSA', 'nama' => 'Glukosa', 'warna' => '#6EE7A0', 'jumlah' => $glu],
        ];

        Http::fake($this->fakeProgress([
            self::API.'/me' => Http::response(['user' => ['id' => 3, 'username' => 'pemain2', 'display_name' => 'Pemain 2'], 'pustaka' => ['dibuka' => 34, 'total' => 54], 'room_aktif' => 8]),
            self::API.'/rooms/active' => Http::response(['room' => [
                ['id' => 1, 'kode' => 'MV-8869', 'status' => 'berjalan', 'level_saat_ini' => 1, 'resource' => $res(26, 3, 3),
                    'aktivitas_terakhir' => now()->subMinutes(20)->toIso8601String(), 'expires_at' => now()->addDays(14)->toIso8601String()],
                ['id' => 7, 'kode' => 'MV-3205', 'status' => 'menunggu', 'level_saat_ini' => 2, 'resource' => $res(0, 0, 0),
                    'aktivitas_terakhir' => now()->subDays(6)->toIso8601String(), 'expires_at' => now()->addDay()->toIso8601String()],
            ]]),
            self::API.'/levels' => Http::response(['resource' => [], 'level' => [
                ['urutan' => 1, 'nama' => 'Struktur Otot', 'deskripsi' => 'Mengenal susunan otot.', 'syarat' => [['kode' => 'ATP', 'nama' => 'ATP', 'butuh' => 8], ['kode' => 'CA', 'nama' => 'Ion Ca²⁺', 'butuh' => 3]]],
                ['urutan' => 2, 'nama' => 'Kontraksi Otot', 'deskripsi' => 'Proses kontraksi.', 'syarat' => [['kode' => 'ATP', 'nama' => 'ATP', 'butuh' => 10]]],
            ]]),
        ]));

        $this->withSession(['player' => ['username' => 'pemain2', 'display_name' => 'Pemain 2', 'token' => 't']])
            ->get('/akun')
            ->assertOk()
            ->assertSeeInOrder(['Kartu dibuka', '34 / 54', 'Room aktif', '8'])
            ->assertSeeInOrder(['MV-8869', 'Berjalan', 'Level 1 · Struktur Otot', '26', '/ 8', 'Resource cukup untuk naik level'])
            ->assertSeeInOrder(['MV-3205', 'Menunggu pemain', 'Segera berakhir', 'Level 2 · Kontraksi Otot', '/ 10'])
            ->assertSeeInOrder(['Mengenal susunan otot.', '8 ATP', 'Sedang dimainkan di 1 room'])
            ->assertDontSee('url(x)', false);
    }

    public function test_halaman_akun_wajib_masuk_dan_keluar_menghapus_session(): void
    {
        $this->get('/akun')->assertRedirect('/masuk');

        Http::fake([self::API.'/*' => Http::response([])]);
        $this->withSession(['player' => ['username' => 'rani_otot', 'display_name' => 'Rani', 'token' => 't']])
            ->get('/masuk')->assertRedirect('/akun');

        $this->post('/keluar')->assertRedirect('/')->assertSessionMissing('player');
        $this->get('/akun')->assertRedirect('/masuk');
    }
}
