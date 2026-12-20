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
}
