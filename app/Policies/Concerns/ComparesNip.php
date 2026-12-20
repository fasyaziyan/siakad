<?php

namespace App\Policies\Concerns;

use App\Models\Guru;

trait ComparesNip
{
    /**
     * Apakah $idGuru (misalnya kelas.id_wali atau mapel.id_guru) menunjuk guru
     * ini. Dibandingkan sebagai teks: ID lama berupa NIP yang bisa terbaca
     * sebagai angka.
     */
    protected function samaNip(Guru $guru, $idGuru): bool
    {
        return $idGuru !== null && (string) $guru->getKey() === (string) $idGuru;
    }
}
