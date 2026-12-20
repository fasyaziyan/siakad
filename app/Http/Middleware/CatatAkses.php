<?php

namespace App\Http\Middleware;

use App\Models\LogAkses;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Catat akses data pribadi di log_akses setelah halaman berhasil dibuka,
 * misalnya `catat:lihat_siswa,siswa` (aksi, lalu nama parameter route yang
 * berisi siswa atau kelas). Halaman yang ditolak (403, 404, redirect karena
 * validasi) tidak dicatat.
 */
class CatatAkses
{
    public function handle(Request $request, Closure $next, string $aksi, ?string $parameter = null): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() < 300) {
            $subjek = $parameter !== null ? $request->route($parameter) : null;
            LogAkses::catat($aksi, $subjek instanceof Model ? $subjek : null);
        }

        return $response;
    }
}
