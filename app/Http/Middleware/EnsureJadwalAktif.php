<?php

namespace App\Http\Middleware;

use App\Models\Jadwal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Input nilai dan catatan rapot hanya boleh saat ada jadwal berstatus Active.
 * Sebelumnya jadwal hanya dicek di Blade (tombol dimatikan), jadi request
 * langsung ke route tetap tersimpan.
 */
class EnsureJadwalAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Jadwal::where('status', 'Active')->exists()) {
            abort(403, 'Jadwal input nilai sedang ditutup.');
        }

        return $next($request);
    }
}
