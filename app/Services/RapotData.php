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
 */
final class RapotData
{
    public function __construct(
        public readonly Collection $nilai,
        public readonly int|float $total,
        public readonly int|float $rataRata,
        public readonly mixed $kkm,
        public readonly ?Rapot $catatan = null,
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
        ];
    }
}
