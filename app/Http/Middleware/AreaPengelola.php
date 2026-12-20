<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman pengelola hanya terbuka di SIAKAD_HOST_PENGELOLA kalau diisi.
 * Di alamat sekolah, /pengelola membalas 404, jadi sesi admin sekolah tidak
 * pernah bercampur dengan sesi pengelola. Guard bawaan dijadikan
 * "pengelola" supaya auth()->user() menunjuk ke pengelola.
 */
class AreaPengelola
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower((string) config('siakad.host_pengelola'));

        if ($host !== '' && strtolower($request->getHost()) !== $host) {
            abort(404);
        }

        Auth::shouldUse('pengelola');

        return $next($request);
    }
}
