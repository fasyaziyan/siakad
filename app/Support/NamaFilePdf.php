<?php

namespace App\Support;

class NamaFilePdf
{
    /**
     * Nama file PDF tidak boleh mengandung "/" atau "\" (misalnya tahun ajaran "2025/2026"),
     * karena laravel-dompdf v3 memakai HeaderUtils Symfony yang menolak karakter itu.
     */
    public static function aman(string $filename): string
    {
        return str_replace(['/', '\\'], '-', $filename);
    }
}
