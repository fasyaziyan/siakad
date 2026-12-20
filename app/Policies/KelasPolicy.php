<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\Kelas;
use App\Policies\Concerns\ComparesNip;

class KelasPolicy
{
    use ComparesNip;

    /** Guru hanya boleh membuka kelas yang dia walikan. */
    public function wali(Guru $guru, Kelas $kelas): bool
    {
        return $this->samaNip($guru, $kelas->id_wali);
    }
}
