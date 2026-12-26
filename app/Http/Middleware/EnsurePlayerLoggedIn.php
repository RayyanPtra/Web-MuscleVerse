<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman khusus pemain yang sudah masuk. */
class EnsurePlayerLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('player')) {
            return redirect()->guest(route('login'))->with('status', 'Masuk dulu untuk membuka halaman itu.');
        }

        return $next($request);
    }
}
