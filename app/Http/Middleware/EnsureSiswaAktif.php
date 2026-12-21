<?php

namespace App\Http\Middleware;

use App\Support\AksesLulus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Siswa yang sudah lulus atau keluar tidak bisa memakai akunnya lagi, kecuali
 * untuk membuka dan mencetak rapor yang sudah terbit selama masa akses rapor
 * sekolah (AksesLulus). Halaman lain diarahkan ke daftar rapor.
 *
 * Setelah masa itu habis, atau kalau sekolah tidak memberi akses, sesi yang
 * masih terbuka ditutup. Rapotnya tetap bisa dicetak oleh admin atau wali
 * kelas terakhirnya.
 *
 * Dipasang setelah `role:siswa`.
 */
class EnsureSiswaAktif
{
    /** Route yang masih boleh dibuka siswa lulus atau keluar. */
    public const ROUTE_LULUS = ['siswa.index_rapot', 'siswa.rapot_detail', 'siswa.rapot_cetak'];

    public function handle(Request $request, Closure $next): Response
    {
        $siswa = Auth::guard('siswa')->user();

        if ($siswa === null || $siswa->isAktif()) {
            return $next($request);
        }

        if (AksesLulus::berlaku($siswa)) {
            return $request->routeIs(...self::ROUTE_LULUS)
                ? $next($request)
                : redirect()->route('siswa.index_rapot');
        }

        Auth::guard('siswa')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('nonaktif', true);
    }
}
