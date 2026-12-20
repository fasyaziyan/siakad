<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun dengan password dari admin (akun baru atau password yang direset)
 * harus mengganti passwordnya dulu. Semua halaman lain diarahkan ke Ganti
 * password, kecuali logout. Pengelola yang masuk membantu tidak dipaksa.
 */
class WajibGantiPassword
{
    private const BOLEH = ['password.edit', 'password.update', 'logout', 'masuk-pengelola', 'masuk-pengelola.selesai'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs(...self::BOLEH) || TentukanSekolah::areaPengelola($request) || $request->session()->has(\App\Http\Controllers\MasukPengelolaController::SESI)) {
            return $next($request);
        }

        foreach (['user', 'guru', 'siswa', 'ortu'] as $guard) {
            if (Auth::guard($guard)->user()?->harus_ganti_password) {
                if ($request->expectsJson()) {
                    abort(403, 'Ganti password dulu.');
                }

                return redirect()->route('password.edit');
            }
        }

        return $next($request);
    }
}
