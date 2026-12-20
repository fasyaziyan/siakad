<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Nama file PDF tidak boleh mengandung "/" atau "\" (misalnya tahun ajaran "2025/2026"),
     * karena laravel-dompdf v3 memakai HeaderUtils Symfony yang menolak karakter itu.
     */
    protected function pdfFilename(string $filename): string
    {
        return str_replace(['/', '\\'], '-', $filename);
    }

    /**
     * Hapus foto profil di public/{folder}. Nama file selalu diambil dari
     * database (bukan dari request) dan dipotong dengan basename(), jadi
     * tidak bisa dipakai untuk menghapus file di luar folder foto.
     * default.png dipakai bersama semua siswa, jadi tidak pernah dihapus.
     */
    protected function hapusFoto(string $folder, ?string $filename): void
    {
        if (! $filename || basename($filename) === 'default.png') {
            return;
        }

        $path = public_path($folder.'/'.basename($filename));
        if (is_file($path)) {
            unlink($path);
        }
    }
}
