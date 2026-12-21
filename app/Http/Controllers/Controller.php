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
     * Semester (id_kuri) yang dipilih lewat ?kuri= di halaman rapot. Kosong
     * berarti semester sekarang.
     */
    protected function semesterDipilih(Request $request): ?string
    {
        $kuri = $request->query('kuri');

        return is_string($kuri) && $kuri !== '' ? $kuri : null;
    }
}
