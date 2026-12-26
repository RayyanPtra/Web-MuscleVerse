<?php

namespace App\Http\Controllers;

use App\Services\MuscleVerseApi;
use App\Support\ProgressPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Halaman akun + progres pemain. Data diambil dari API memakai token
 * pemain yang sedang masuk, jadi setiap pemain hanya melihat datanya sendiri.
 */
class AccountController extends Controller
{
    public function show(Request $request, MuscleVerseApi $api, ProgressPresenter $presenter): View|RedirectResponse
    {
        $player = $request->session()->get('player');
        $token = $player['token'] ?? null;

        $raw = $token ? $api->playerProgress($token) : [];

        // Token sudah tidak berlaku di server -> minta masuk ulang
        if (collect($raw)->contains(fn ($r) => $r['status'] === 401)) {
            $request->session()->forget('player');
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Sesi kamu sudah berakhir. Silakan masuk lagi.');
        }

        // Perbarui nama tampilan bila API /me mengembalikan data terbaru
        if (($raw['me']['ok'] ?? false)) {
            $me = Arr::get($raw['me']['json'], 'data.user') ?? Arr::get($raw['me']['json'], 'user')
                ?? Arr::get($raw['me']['json'], 'data') ?? $raw['me']['json'];
            if (is_array($me) && ! empty($me['display_name']) && is_string($me['display_name'])) {
                $player['display_name'] = $me['display_name'];
                $request->session()->put('player.display_name', $me['display_name']);
            }
        }

        return view('akun', [
            'player' => $player,
            'hasToken' => (bool) $token,
            'progress' => $presenter->build($raw),
            // JSON mentah hanya ditampilkan saat dijalankan di laptop (APP_ENV=local)
            'raw' => app()->isLocal() ? $raw : null,
        ]);
    }
}
