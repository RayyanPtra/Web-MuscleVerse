<?php

namespace App\Http\Controllers;

use App\Services\ApiResult;
use App\Services\MuscleVerseApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Login & register pemain. Akun disimpan di API Muscle Verse,
 * website hanya menyimpan token dan data pemain di session.
 */
class AuthController extends Controller
{
    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'alpha_dash' => 'Username hanya boleh huruf, angka, - dan _.',
        'min' => ':attribute minimal :min karakter.',
        'max' => ':attribute maksimal :max karakter.',
        'confirmed' => 'Konfirmasi password tidak sama.',
    ];

    private const ATTRIBUTES = [
        'username' => 'Username',
        'password' => 'Password',
        'display_name' => 'Nama tampilan',
    ];

    public function __construct(private readonly MuscleVerseApi $api) {}

    public function showLogin(): View
    {
        return view('auth.form', ['mode' => 'login']);
    }

    public function showRegister(): View
    {
        return view('auth.form', ['mode' => 'register']);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $result = $this->api->login($data['username'], $data['password']);

        if (! $result->ok) {
            return $this->backWithApiErrors($result, 'username');
        }

        return $this->startSession($request, $result, $data['username'], null, 'Selamat datang kembali');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'max:50'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $result = $this->api->register($data['username'], $data['display_name'], $data['password']);

        if (! $result->ok) {
            return $this->backWithApiErrors($result, 'username');
        }

        // Jika API register tidak langsung memberi token, masuk otomatis lewat API login.
        if (! $result->token) {
            $login = $this->api->login($data['username'], $data['password']);
            if (! $login->ok) {
                return redirect()->route('login')
                    ->withInput(['username' => $data['username']])
                    ->with('status', 'Akun berhasil dibuat. Silakan masuk.');
            }
            $result = $login;
        }

        return $this->startSession($request, $result, $data['username'], $data['display_name'], 'Akun berhasil dibuat. Selamat datang');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->api->logout($request->session()->get('player.token'));

        $request->session()->forget('player');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kamu sudah keluar dari akun.');
    }

    private function startSession(Request $request, ApiResult $result, string $username, ?string $displayName, string $greeting): RedirectResponse
    {
        $user = $result->user ?? [];
        $name = $user['display_name'] ?? $user['name'] ?? $displayName ?? $username;

        $request->session()->regenerate();
        $request->session()->put('player', [
            'id' => $user['id'] ?? null,
            'username' => $user['username'] ?? $username,
            'display_name' => $name,
            'token' => $result->token,
        ]);

        return redirect()->intended(route('akun'))->with('status', $greeting.', '.$name.'!');
    }

    /**
     * Kembalikan pengguna ke form dengan pesan error dari API.
     * Error per field (422) dipasang di field-nya, error lain di bagian atas form.
     */
    private function backWithApiErrors(ApiResult $result, string $fallbackField): RedirectResponse
    {
        $errors = [];
        foreach ($result->errors as $field => $messages) {
            $errors[$field] = array_map('strval', (array) $messages);
        }

        if ($errors === []) {
            // 401 / 403 = data akun salah, sisanya = masalah server
            $errors[in_array($result->status, [401, 403], true) ? $fallbackField : 'api'] = [$result->message];
        }

        return back()->withErrors($errors)->withInput(request()->except('password', 'password_confirmation'));
    }
}
