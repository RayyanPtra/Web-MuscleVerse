<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Endpoint admin untuk mengelola akun pemain.
 * Dipanggil oleh panel admin website, dilindungi middleware EnsureAdminApiKey.
 *
 * SESUAIKAN bila perlu:
 *  - MODEL  : model akun pemain (default App\Models\User).
 *  - Kolom  : username, display_name, password (sama seperti endpoint register).
 */
class PlayerController extends Controller
{
    /** Model akun pemain. Ganti bila API memakai model lain, mis. App\Models\Player. */
    private const MODEL = User::class;

    /** Aturan password, samakan dengan endpoint register. */
    private const PASSWORD_MIN = 6;

    /** GET /api/admin/players?cari=rani&page=1 */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['cari' => ['nullable', 'string', 'max:50']]);
        $search = trim((string) $request->query('cari', ''));

        $players = $this->query()
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('username', 'like', $like)->orWhere('display_name', 'like', $like));
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'data' => $players->getCollection()->map(fn ($p) => $this->present($p))->values(),
            'meta' => [
                'halaman' => $players->currentPage(),
                'halaman_terakhir' => $players->lastPage(),
                'per_halaman' => $players->perPage(),
                'total' => $players->total(),
            ],
        ]);
    }

    /** GET /api/admin/players/{id} */
    public function show(int $id): JsonResponse
    {
        return response()->json(['user' => $this->present($this->find($id))]);
    }

    /** PUT /api/admin/players/{id}  body: {username?, display_name?} */
    public function update(Request $request, int $id): JsonResponse
    {
        $player = $this->find($id);

        $data = $request->validate([
            'username' => ['sometimes', 'required', 'string', 'alpha_dash:ascii', 'max:50',
                Rule::unique($player->getTable(), 'username')->ignore($player->getKey())],
            'display_name' => ['sometimes', 'required', 'string', 'max:50'],
        ], [
            'username.unique' => 'Username sudah dipakai pemain lain.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, - dan _.',
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
        ], ['username' => 'Username', 'display_name' => 'Nama tampilan']);

        $player->forceFill($data)->save();
        Log::info('Admin API: data pemain diubah', ['id' => $player->getKey(), 'kolom' => array_keys($data)]);

        return response()->json(['message' => 'Data pemain diperbarui.', 'user' => $this->present($player)]);
    }

    /** PUT /api/admin/players/{id}/password  body: {password, password_confirmation} */
    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $player = $this->find($id);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:'.self::PASSWORD_MIN, 'max:100', 'confirmed'],
        ], [
            'required' => 'Password baru wajib diisi.',
            'min' => 'Password minimal :min karakter.',
            'confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        DB::transaction(function () use ($player, $data) {
            $player->forceFill(['password' => Hash::make($data['password'])])->save();
            $this->revokeTokens($player); // pemain harus login ulang dengan password baru
        });
        Log::info('Admin API: password pemain direset', ['id' => $player->getKey()]);

        return response()->json(['message' => 'Password pemain berhasil direset.']);
    }

    /** DELETE /api/admin/players/{id} */
    public function destroy(int $id): JsonResponse
    {
        $player = $this->find($id);
        $username = $player->username;

        DB::transaction(function () use ($player) {
            $this->revokeTokens($player);
            // Data lain milik pemain (room, kartu, dst.) ikut terhapus bila foreign key
            // di migration memakai ->cascadeOnDelete(). Bila tidak, hapus manual di sini.
            $player->delete();
        });
        Log::info('Admin API: akun pemain dihapus', ['id' => $id, 'username' => $username]);

        return response()->json(['message' => "Akun {$username} sudah dihapus."]);
    }

    // ------------------------------------------------------------------

    private function query()
    {
        $model = self::MODEL;

        return $model::query();
    }

    private function find(int $id): Model
    {
        $player = $this->query()->find($id);
        abort_if(! $player, 404, 'Pemain tidak ditemukan.');

        return $player;
    }

    /** Hanya kolom aman yang dikirim (password & token tidak pernah ikut). */
    private function present(Model $p): array
    {
        return [
            'id' => $p->getKey(),
            'username' => $p->username,
            'display_name' => $p->display_name,
            'dibuat' => optional($p->created_at)->toIso8601String(),
            'diperbarui' => optional($p->updated_at)->toIso8601String(),
        ];
    }

    /** Hapus semua token login (Laravel Sanctum). Aman walau Sanctum tidak dipakai. */
    private function revokeTokens(Model $player): void
    {
        if (method_exists($player, 'tokens')) {
            $player->tokens()->delete();
        }
    }
}
