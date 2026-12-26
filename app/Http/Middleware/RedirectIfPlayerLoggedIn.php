<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman masuk/daftar tidak perlu dibuka lagi bila sudah masuk. */
class RedirectIfPlayerLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('player')) {
            return redirect()->route('akun');
        }

        return $next($request);
    }
}
