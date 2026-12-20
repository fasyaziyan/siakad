<?php

namespace App\Http\Middleware;

use App\Support\SekolahAktif;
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
 * Akun yang terdaftar di sekolah lain mendapat 403.
 * Guard yang cocok dijadikan guard default, sehingga auth()->user(),
 * Gate dan Policy memakai user yang benar.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                // Akun selalu dicari di sekolah yang sedang dibuka (SekolahScope),
                // jadi ini hanya penjagaan kedua: akun sekolah lain tidak dilayani.
                $sekolahId = Auth::guard($guard)->user()->sekolah_id;
                if ($sekolahId !== null && (int) $sekolahId !== SekolahAktif::id()) {
                    abort(403, 'Akun ini terdaftar di sekolah lain.');
                }

                // Guru yang dinonaktifkan admin keluar dari sesinya.
                if ($guard === 'guru' && ! Auth::guard($guard)->user()->aktif) {
                    Auth::guard($guard)->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect('/')->with('nonaktif', 'Akun guru ini sudah dinonaktifkan. Hubungi admin sekolah.');
                }

                Auth::shouldUse($guard);

                return $next($request);
            }
        }

        abort(403, 'Kamu tidak punya akses ke halaman ini.');
    }
}
