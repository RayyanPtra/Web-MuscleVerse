<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MuscleVerseAdminApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Kelola akun pemain. Data akun ada di server API, jadi semua aksi diteruskan
 * ke endpoint /api/admin/players lewat MuscleVerseAdminApi.
 */
class PlayerController extends Controller
{
    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'min' => ':attribute minimal :min karakter.',
        'max' => ':attribute maksimal :max karakter.',
        'alpha_dash' => ':attribute hanya boleh huruf, angka, - dan _.',
        'confirmed' => 'Konfirmasi password tidak sama.',
    ];

    private const ATTRIBUTES = ['username' => 'Username', 'display_name' => 'Nama tampilan', 'password' => 'Password baru'];

    public function __construct(private MuscleVerseAdminApi $api)
    {
    }

    public function index(Request $request): View
    {
        $request->validate(['cari' => ['nullable', 'string', 'max:50'], 'page' => ['nullable', 'integer', 'min:1']]);
        $search = trim((string) $request->query('cari', ''));
        $res = $this->api->players($search !== '' ? $search : null, (int) $request->query('page', 1));

        return view('admin.pemain.index', [
            'search' => $search,
            'error' => $res['ok'] ? null : $res['message'],
            'players' => $res['ok'] ? array_values(array_filter((array) ($res['json']['data'] ?? []), 'is_array')) : [],
            'meta' => (array) ($res['json']['meta'] ?? []),
        ]);
    }

    public function edit(int $id): View|RedirectResponse
    {
        $res = $this->api->player($id);
        if (! $res['ok']) {
            return redirect()->route('admin.pemain.index')->withErrors(['api' => $res['message']]);
        }

        return view('admin.pemain.edit', ['player' => (array) ($res['json']['user'] ?? [])]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validateWithBag('data', [
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:30'],
            'display_name' => ['required', 'string', 'max:50'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $res = $this->api->update($id, $data);
        if (! $res['ok']) {
            return $this->failed($res, 'data', ['username', 'display_name']);
        }
        Log::info('Panel admin: data pemain diubah', ['admin' => $request->user()->email, 'pemain' => $id]);

        return redirect()->route('admin.pemain.edit', $id)->with('status', 'Data pemain '.$data['username'].' diperbarui.');
    }

    public function password(Request $request, int $id): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $res = $this->api->resetPassword($id, $data['password'], (string) $request->input('password_confirmation'));
        if (! $res['ok']) {
            return $this->failed($res, 'password', ['password']);
        }
        Log::info('Panel admin: password pemain direset', ['admin' => $request->user()->email, 'pemain' => $id]);

        return redirect()->route('admin.pemain.edit', $id)
            ->with('status', 'Password berhasil direset. Pemain harus masuk ulang dengan password baru.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $res = $this->api->delete($id);
        if (! $res['ok']) {
            return back()->withErrors(['api' => $res['message']]);
        }
        Log::info('Panel admin: akun pemain dihapus', ['admin' => $request->user()->email, 'pemain' => $id]);

        return redirect()->route('admin.pemain.index')->with('status', $res['message'] ?: 'Akun pemain sudah dihapus.');
    }

    /** Error 422 dari API dipasang ke kolom form; error lain tampil di atas halaman. */
    private function failed(array $res, string $bag, array $fields): RedirectResponse
    {
        $errors = [];
        if ($res['status'] === 422) {
            foreach ($res['errors'] as $field => $messages) {
                $errors[in_array($field, $fields, true) ? $field : 'api'] = (array) $messages;
            }
        }
        $errors = $errors ?: ['api' => [$res['message']]];

        return back()->withErrors($errors, $bag)->withInput($bag === 'password' ? [] : request()->except('password', 'password_confirmation'));
    }
}
