<?php

namespace App\Services;

use App\Models\Rapot;
use Illuminate\Support\Collection;

/**
 * Isi satu rapot: nilai per mapel (gabungan baris mapel, detnilai dan rapot),
 * total, rata-rata, KKM sekolah, dan baris rapot (catatan wali dan absensi).
 *
 * Catatan diambil terpisah dari nilai, supaya halaman dan PDF rapot tetap
 * bisa dibuka walaupun siswa belum punya nilai sama sekali.
 *
 * label berisi kelas, tingkat, semester, tahun ajaran dan wali kelas rapot
 * itu (bukan kelas siswa sekarang). sekarang = semester yang sedang berjalan,
 * satu-satunya yang catatannya boleh diubah wali kelas.
 */
final class RapotData
{
    public function __construct(
        public readonly Collection $nilai,
        public readonly int|float $total,
        public readonly int|float $rataRata,
        public readonly mixed $kkm,
        public readonly ?Rapot $catatan = null,
        public readonly array $label = [],
        public readonly ?string $idKuri = null,
        public readonly bool $sekarang = true,
    ) {
    }

    /**
     * Variabel untuk view, dengan nama yang sama seperti sebelumnya.
     */
    public function toView(): array
    {
        return [
            'nilai' => $this->nilai,
            'total' => $this->total,
            'rata_rata' => $this->rataRata,
            'kkm' => $this->kkm,
            'catatan' => $this->catatan,
            'label' => $this->label,
            'id_kuri' => $this->idKuri,
            'semester_sekarang' => $this->sekarang,
        ];
    }
}
