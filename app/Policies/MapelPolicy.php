<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\Mapel;
use App\Policies\Concerns\ComparesNip;

class MapelPolicy
{
    use ComparesNip;

    /** Guru hanya boleh mengisi nilai mapel yang dia ajar. */
    public function inputNilai(Guru $guru, Mapel $mapel): bool
    {
        return $this->samaNip($guru, $mapel->id_guru);
    }
}
