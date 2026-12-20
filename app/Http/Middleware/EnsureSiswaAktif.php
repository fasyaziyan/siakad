<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Siswa yang sudah lulus atau keluar tidak bisa memakai akunnya lagi. Sesi
 * yang masih terbuka saat admin mencatat lulus atau keluar ikut ditutup.
 * Rapotnya tetap bisa dicetak oleh admin atau wali kelas terakhirnya.
 *
 * Dipasang setelah `role:siswa`.
 */
class EnsureSiswaAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $siswa = Auth::guard('siswa')->user();

        if ($siswa !== null && ! $siswa->isAktif()) {
            Auth::guard('siswa')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/')->with('nonaktif', true);
        }

        return $next($request);
    }
}
