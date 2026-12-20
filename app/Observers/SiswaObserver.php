<?php

namespace App\Observers;

use App\Models\LogAkses;
use App\Models\Siswa;

/**
 * Catat perubahan data siswa di log akses (UU PDP): siapa menambah, mengubah
 * atau menghapus, dan kolom apa yang berubah (bukan isinya). Perubahan tanpa
 * orang yang login, misalnya perintah artisan, tidak dicatat.
 */
class SiswaObserver
{
    /** Kolom yang berubah tanpa arti bagi data pribadi. */
    private const ABAIKAN = ['updated_at', 'created_at', 'remember_token'];

    public function created(Siswa $siswa): void
    {
        LogAkses::catat(LogAkses::TAMBAH_SISWA, $siswa);
    }

    public function updated(Siswa $siswa): void
    {
        $kolom = array_values(array_diff(array_keys($siswa->getChanges()), self::ABAIKAN));
        if ($kolom === []) {
            return;
        }

        LogAkses::catat(LogAkses::UBAH_SISWA, $siswa, 'Kolom: '.implode(', ', $kolom));
    }

    public function deleted(Siswa $siswa): void
    {
        LogAkses::catat(LogAkses::HAPUS_SISWA, $siswa, 'Nama: '.$siswa->nama);
    }
}
