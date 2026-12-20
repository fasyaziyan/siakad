<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Policies\Concerns\ComparesNip;

class SiswaPolicy
{
    use ComparesNip;

    /** Wali kelas hanya boleh membuka rapot, profil dan catatan siswa di kelasnya. */
    public function wali(Guru $guru, Siswa $siswa): bool
    {
        return $this->samaNip($guru, Kelas::where('id_kelas', $siswa->id_kelas)->value('nip'));
    }
}
