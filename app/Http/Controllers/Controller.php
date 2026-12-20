<?php

namespace App\Http\Controllers;

use App\Support\NamaFilePdf;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Nama file PDF yang aman untuk header Content-Disposition, lihat NamaFilePdf.
     */
    protected function pdfFilename(string $filename): string
    {
        return NamaFilePdf::aman($filename);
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

    /**
     * Semester (id_kuri) yang dipilih lewat ?kuri= di halaman rapot. Kosong
     * berarti semester sekarang.
     */
    protected function semesterDipilih(Request $request): ?string
    {
        $kuri = $request->query('kuri');

        return is_string($kuri) && $kuri !== '' ? $kuri : null;
    }
}
