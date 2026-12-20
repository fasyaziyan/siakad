<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Isi satu rapot: nilai per mapel (gabungan baris mapel, detnilai dan rapot),
 * total, rata-rata dan KKM sekolah.
 */
final class RapotData
{
    public function __construct(
        public readonly Collection $nilai,
        public readonly int|float $total,
        public readonly int|float $rataRata,
        public readonly mixed $kkm,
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
        ];
    }
}
