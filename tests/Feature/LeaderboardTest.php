<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Halaman leaderboard (API tiruan, server game asli tidak dipanggil).
 */
class LeaderboardTest extends TestCase
{
    private const API = 'http://api.test/api';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.muscleverse_api.url' => self::API, 'services.muscleverse_api.host' => null]);
        Http::preventStrayRequests();
    }

    private function global(array $players = null): array
    {
        return [
            'diperbarui' => '2026-12-17T11:38:10+00:00',
            'aturan_poin' => ['juara_1' => 10, 'juara_2' => 6, 'juara_3' => 4, 'selesai' => 2, 'menang_battle' => 1],
            'min_pemain_per_room' => 2,
            'total_pemain' => 2,
            'pemain' => $players ?? [
                ['peringkat' => 1, 'user_id' => 3, 'nama' => 'Otot Kuat', 'poin' => 17, 'juara_1' => 1, 'juara_2' => 1, 'juara_3' => 0,
                    'selesai' => 2, 'dimainkan' => 3, 'menang_battle' => 1, 'jawaban_benar' => 9],
                ['peringkat' => 2, 'user_id' => 4, 'nama' => '<b>Sarkomer</b>', 'poin' => 6, 'juara_1' => 0, 'juara_2' => 1, 'juara_3' => 0,
                    'selesai' => 1, 'dimainkan' => 1, 'menang_battle' => 0, 'jawaban_benar' => 2],
            ],
        ];
    }

    private function room(string $status = 'berjalan'): array
    {
        return [
            'room' => ['kode' => 'MV-4847', 'status' => $status, 'jumlah_pemain' => 2, 'dimulai' => true],
            'diperbarui' => '2026-12-17T11:38:10+00:00',
            'pemain' => [
                ['peringkat' => 1, 'nama' => 'Otot Kuat', 'status' => 'selesai', 'level' => 3, 'level_terakhir' => 3, 'selesai' => true,
                    'urutan_selesai' => 1, 'selesai_at' => '2026-12-17T11:38:07+00:00', 'progres_gerbang_persen' => 100, 'jawaban_benar' => 4, 'menang_battle' => 0],
                ['peringkat' => 2, 'nama' => 'Pemain 1', 'status' => 'aktif', 'level' => 2, 'level_terakhir' => 3, 'selesai' => false,
                    'urutan_selesai' => null, 'selesai_at' => null, 'progres_gerbang_persen' => 80, 'jawaban_benar' => 1, 'menang_battle' => 1],
            ],
        ];
    }

    public function test_menampilkan_peringkat_global_dan_aturan_poin(): void
    {
        Http::fake([self::API.'/leaderboard*' => Http::response($this->global())]);

        $this->get('/leaderboard')
            ->assertOk()
            ->assertSeeText('Otot Kuat')
            ->assertSeeText('17')
            ->assertSee('&lt;b&gt;Sarkomer&lt;/b&gt;', false) // nama di-escape
            ->assertSeeText('Juara 1 di sebuah room')
            ->assertSeeText('+10')
            ->assertSeeText('17/12/2026 18.38 WIB'); // UTC → WIB

        Http::assertSent(fn ($r) => str_contains($r->url(), '/leaderboard?limit=50'));
    }

    public function test_leaderboard_kosong(): void
    {
        Http::fake([self::API.'/leaderboard*' => Http::response($this->global([]))]);
        $this->get('/leaderboard')->assertOk()->assertSeeText('Belum ada pemain di leaderboard');
    }

    public function test_server_bermasalah_tidak_membocorkan_detail(): void
    {
        Http::fake([self::API.'/leaderboard*' => Http::response(['message' => 'boom', 'trace' => ['/home/rahasia']], 500)]);
        $this->get('/leaderboard')->assertOk()
            ->assertSeeText('Server Muscle Verse sedang bermasalah')
            ->assertDontSeeText('/home/rahasia');
    }

    public function test_hasil_cache_tidak_memanggil_api_berulang(): void
    {
        Http::fake([self::API.'/leaderboard*' => Http::response($this->global())]);

        $this->get('/leaderboard')->assertOk();
        $this->get('/leaderboard')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_cari_room_menampilkan_juara_dan_progres(): void
    {
        Http::fake([
            self::API.'/leaderboard/rooms/MV-4847' => Http::response($this->room()),
            self::API.'/leaderboard*' => Http::response($this->global()),
        ]);

        $this->get('/leaderboard?room=mv-4847')
            ->assertOk()
            ->assertSeeText('Room MV-4847')
            ->assertSeeText('Sedang berjalan')
            ->assertSeeText('Juara 1')
            ->assertSeeText('Level 2 / 3')
            ->assertSee('width: 80%', false)
            ->assertSee('data-room-live="1"', false);
    }

    public function test_room_tidak_ditemukan_dan_kode_tidak_valid(): void
    {
        Http::fake([
            self::API.'/leaderboard/rooms/*' => Http::response(['message' => 'Room dengan kode itu tidak ditemukan.'], 404),
            self::API.'/leaderboard*' => Http::response($this->global()),
        ]);

        $this->get('/leaderboard?room=MV-0000')->assertOk()->assertSeeText('Room dengan kode itu tidak ditemukan.');

        // Kode aneh ditolak tanpa memanggil API room
        $this->get('/leaderboard?room=../admin')->assertOk()->assertSeeText('Kode room hanya boleh berisi');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'admin'));
    }

    public function test_endpoint_muat_ulang_room_mengembalikan_html(): void
    {
        Http::fake([self::API.'/leaderboard/rooms/MV-4847' => Http::response($this->room('selesai'))]);

        $this->getJson('/leaderboard/room/MV-4847')
            ->assertOk()
            ->assertJsonPath('live', false)
            ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, 'Room MV-4847') && str_contains($html, 'Selesai'))->etc());
    }

    public function test_menu_navigasi_berisi_leaderboard(): void
    {
        $this->get('/guidebook')->assertOk()->assertSee(route('leaderboard'), false);
    }
}
