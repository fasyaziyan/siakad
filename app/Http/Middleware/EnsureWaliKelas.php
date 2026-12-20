<?php

namespace App\Http\Middleware;

use App\Models\Kelas;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menu wali kelas hanya untuk guru yang menjadi wali minimal satu kelas.
 * Akses ke kelas atau siswa tertentu dicek lagi di KelasPolicy dan SiswaPolicy.
 */
class EnsureWaliKelas
{
    public function handle(Request $request, Closure $next): Response
    {
        $guru = Auth::guard('guru')->user();

        if (! $guru || ! Kelas::where('nip', $guru->getRawOriginal('nip'))->exists()) {
            abort(403, 'Menu ini hanya untuk wali kelas.');
        }

        return $next($request);
    }
}
