<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\Mapel;
use App\Policies\Concerns\ComparesNip;

class MapelPolicy
{
    use ComparesNip;

    /** Guru hanya boleh mengisi nilai mapel aktif yang dia ajar. */
    public function inputNilai(Guru $guru, Mapel $mapel): bool
    {
        return $mapel->aktif && $this->samaNip($guru, $mapel->id_guru);
    }

    /** Mengisi format e-Rapor hanya membaca nilai, jadi mapel nonaktif dari semester lalu juga boleh. */
    public function eksporNilai(Guru $guru, Mapel $mapel): bool
    {
        return $this->samaNip($guru, $mapel->id_guru);
    }
}
