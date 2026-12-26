<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tes endpoint /api/admin/players.
 * Jalankan: php artisan test --filter=AdminPlayerApiTest
 */
class AdminPlayerApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'kunci-uji-123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.admin_api.key' => self::KEY]);
    }

    private function player(string $username, string $name): User
    {
        $u = new User;
        $data = ['username' => $username, 'display_name' => $name, 'password' => Hash::make('lama123')];
        // Isi kolom bawaan Laravel bila tabel masih memilikinya
        if (Schema::hasColumn($u->getTable(), 'name')) {
            $data['name'] = $name;
        }
        if (Schema::hasColumn($u->getTable(), 'email')) {
            $data['email'] = $username.'@contoh.test';
        }
        $u->forceFill($data)->save();

        return $u;
    }

    private function admin(): array
    {
        return ['X-Admin-Key' => self::KEY, 'Accept' => 'application/json'];
    }

    public function test_tanpa_kunci_atau_kunci_salah_ditolak(): void
    {
        $p = $this->player('rani', 'Rani');

        $this->getJson('/api/admin/players')->assertStatus(401);
        $this->getJson('/api/admin/players', ['X-Admin-Key' => 'salah'])->assertStatus(401);
        $this->deleteJson("/api/admin/players/{$p->id}", [], ['X-Admin-Key' => 'salah'])->assertStatus(401);
        $this->assertModelExists($p);

        config(['services.admin_api.key' => '']);
        $this->getJson('/api/admin/players', ['X-Admin-Key' => ''])->assertStatus(503);
    }

    public function test_daftar_dan_cari_pemain_tanpa_membocorkan_password(): void
    {
        $this->player('rani_otot', 'Rani');
        $this->player('budi', 'Budi Santoso');

        $this->getJson('/api/admin/players', $this->admin())
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonStructure(['data' => [['id', 'username', 'display_name', 'dibuat']], 'meta']);

        $this->getJson('/api/admin/players?cari=santo', $this->admin())
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.username', 'budi');
    }

    public function test_ubah_data_pemain(): void
    {
        $rani = $this->player('rani', 'Rani');
        $this->player('budi', 'Budi');

        $this->putJson("/api/admin/players/{$rani->id}", ['display_name' => 'Rani Putri', 'username' => 'rani_p'], $this->admin())
            ->assertOk()->assertJsonPath('user.display_name', 'Rani Putri')->assertJsonPath('user.username', 'rani_p');

        $this->putJson("/api/admin/players/{$rani->id}", ['username' => 'budi'], $this->admin())
            ->assertStatus(422)->assertJsonValidationErrors(['username']);
        $this->putJson("/api/admin/players/{$rani->id}", ['username' => 'ada spasi'], $this->admin())
            ->assertStatus(422)->assertJsonValidationErrors(['username']);
        $this->putJson('/api/admin/players/999999', ['display_name' => 'X'], $this->admin())->assertStatus(404);
    }

    public function test_reset_password(): void
    {
        $rani = $this->player('rani', 'Rani');

        $this->putJson("/api/admin/players/{$rani->id}/password", ['password' => 'baru12', 'password_confirmation' => 'beda12'], $this->admin())
            ->assertStatus(422)->assertJsonValidationErrors(['password']);

        $this->putJson("/api/admin/players/{$rani->id}/password", ['password' => 'baru12', 'password_confirmation' => 'baru12'], $this->admin())
            ->assertOk();
        $this->assertTrue(Hash::check('baru12', $rani->refresh()->password));
    }

    public function test_hapus_pemain(): void
    {
        $rani = $this->player('rani', 'Rani');

        $this->deleteJson("/api/admin/players/{$rani->id}", [], $this->admin())->assertOk();
        $this->assertModelMissing($rani);
        $this->deleteJson("/api/admin/players/{$rani->id}", [], $this->admin())->assertStatus(404);
    }
}
