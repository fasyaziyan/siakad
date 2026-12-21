<?php

namespace App\Http\Middleware;

use App\Models\Sekolah;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman pengelola hanya terbuka di SIAKAD_HOST_PENGELOLA kalau diisi.
 * Di alamat sekolah, /pengelola membalas 404, jadi sesi admin sekolah tidak
 * pernah bercampur dengan sesi pengelola. Guard bawaan dijadikan
 * "pengelola" supaya auth()->user() menunjuk ke pengelola.
 *
 * Kalau SIAKAD_HOST_PENGELOLA kosong tapi SIAKAD_DOMAIN diisi (sudah banyak
 * sekolah), /pengelola tetap ditolak di alamat sekolah: subdomain
 * {slug}.{SIAKAD_DOMAIN} dan domain sendiri sekolah. Yang masih terbuka
 * hanya alamat lain, misalnya alamat IP server.
 */
class AreaPengelola
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower((string) config('siakad.host_pengelola'));

        if ($host !== '' && strtolower($request->getHost()) !== $host) {
            abort(404);
        }
        if ($host === '' && self::alamatSekolah($request->getHost())) {
            abort(404);
        }

        Auth::shouldUse('pengelola');

        return $next($request);
    }

    /** Subdomain SIAKAD_DOMAIN (terdaftar atau tidak) atau domain sendiri sekolah. */
    public static function alamatSekolah(string $host): bool
    {
        $host = strtolower($host);
        $domain = strtolower((string) config('siakad.domain'));
        if ($domain === '') {
            return false;
        }

        return str_ends_with($host, '.'.$domain) || Sekolah::where('domain', $host)->exists();
    }
}
