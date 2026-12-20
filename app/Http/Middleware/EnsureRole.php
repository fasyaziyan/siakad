<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya meneruskan request dari guard yang disebut, misalnya `role:user`
 * untuk admin, `role:guru` atau `role:siswa`.
 *
 * Dipasang setelah `auth:user,guru,siswa`, jadi tamu sudah diarahkan ke
 * halaman login. User yang login dengan guard lain mendapat 403.
 * Guard yang cocok dijadikan guard default, sehingga auth()->user(),
 * Gate dan Policy memakai user yang benar.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::shouldUse($guard);

                return $next($request);
            }
        }

        abort(403, 'Kamu tidak punya akses ke halaman ini.');
    }
}
