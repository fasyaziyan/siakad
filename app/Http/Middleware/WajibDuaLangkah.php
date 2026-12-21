<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengelola yang belum mengaktifkan verifikasi dua langkah hanya bisa
 * membuka halaman Keamanan Akun sampai verifikasi itu aktif. Satu akun
 * pengelola bisa membuka data semua sekolah, jadi password saja tidak cukup.
 *
 * Dipasang setelah `auth:pengelola`.
 */
class WajibDuaLangkah
{
    public function handle(Request $request, Closure $next): Response
    {
        $akun = Auth::guard('pengelola')->user();

        if ($akun !== null && ! $akun->pakaiDuaLangkah() && ! $request->routeIs('pengelola.keamanan', 'pengelola.keamanan.*', 'pengelola.logout')) {
            return redirect()->route('pengelola.keamanan');
        }

        return $next($request);
    }
}
