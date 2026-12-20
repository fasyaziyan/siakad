<?php

namespace App\Http\Middleware;

use App\Support\ModulSekolah;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman modul tambahan (misalnya `modul:presensi`) hanya terbuka di sekolah
 * yang menyalakan modul itu. Sekolah lain mendapat 404, seperti halaman yang
 * tidak ada.
 */
class EnsureModulAktif
{
    public function handle(Request $request, Closure $next, string $modul): Response
    {
        abort_unless(ModulSekolah::nyala($modul), 404);

        return $next($request);
    }
}
