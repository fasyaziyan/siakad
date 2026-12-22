<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * ID baru berurutan untuk data master lama, misalnya KLS-000012 setelah
 * KLS-000011. Nomornya dihitung dari semua sekolah, karena ID ini kunci utama
 * tabelnya. ID dengan awalan lain (ULID) diabaikan.
 */
class IdMaster
{
    public static function baru(string $tabel, string $kolom, string $awalan, int $digit): string
    {
        $terakhir = DB::table($tabel)->where($kolom, 'like', $awalan.'%')->max($kolom);
        $nomor = $terakhir === null ? 0 : (int) substr($terakhir, strlen($awalan));

        return $awalan.str_pad((string) ($nomor + 1), $digit, '0', STR_PAD_LEFT);
    }
}
