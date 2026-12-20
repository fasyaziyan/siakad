<?php

namespace App\Policies;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Policies\Concerns\ComparesNip;
use App\Services\RapotService;

class SiswaPolicy
{
    use ComparesNip;

    /**
     * Wali kelas hanya boleh membuka rapot, profil dan catatan siswa di kelasnya.
     * Untuk siswa lulus atau keluar: wali kelas di semester terakhirnya, bukan
     * wali kelas itu sekarang (kelasnya bisa sudah dipegang guru lain).
     */
    public function wali(Guru $guru, Siswa $siswa): bool
    {
        if (! $siswa->isAktif()) {
            return $this->samaNip($guru, self::idWaliTerakhir($siswa));
        }

        return $this->samaNip($guru, Kelas::where('id_kelas', $siswa->id_kelas)->value('id_wali'));
    }

    /**
     * ID guru wali kelas di semester terakhir siswa: label yang dibekukan di
     * riwayat, atau wali kelas itu sekarang kalau labelnya belum dibekukan.
     */
    public static function idWaliTerakhir(Siswa $siswa): ?string
    {
        $terakhir = app(RapotService::class)->daftarSemester($siswa)->last();
        if ($terakhir === null) {
            return Kelas::where('id_kelas', $siswa->id_kelas)->value('id_wali');
        }

        return $terakhir->id_wali ?? Kelas::where('id_kelas', $terakhir->id_kelas)->value('id_wali');
    }
}
