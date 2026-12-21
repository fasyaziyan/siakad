<?php

namespace App\Http\Middleware;

use App\Models\Guru;
use App\Services\KeuanganSiswa;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman keuangan siswa: admin, dan guru yang ditunjuk admin sebagai
 * bendahara. Guru lain mendapat 403. Dipasang setelah `role:user,guru`.
 */
class EnsureBendahara
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('user')->check()) {
            return $next($request);
        }

        $guru = Auth::guard('guru')->user();
        abort_unless($guru instanceof Guru && app(KeuanganSiswa::class)->guruBendahara($guru), 403, 'Halaman keuangan hanya untuk admin dan bendahara.');

        return $next($request);
    }
}
