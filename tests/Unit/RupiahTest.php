<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Isian rupiah dari form keuangan dan tabungan. Siakad memakai rupiah
 * bulat, jadi sen nol (",00") dibuang dan sen lain ditolak, bukan ikut
 * menjadi angka ("150.000,00" dulu terbaca 15.000.000).
 */
class RupiahTest extends TestCase
{
    public static function isianBenar(): array
    {
        return [
            ['150000', 150000],
            ['150.000', 150000],
            ['Rp 150.000', 150000],
            ['Rp. 150.000', 150000],
            ['rp150.000', 150000],
            ['1.500.000', 1500000],
            ['150,000', 150000],
            ['150.000,00', 150000],
            ['150.000,0', 150000],
            ['Rp 1.500.000,00', 1500000],
            ['150000.00', 150000],
            ['150000,00', 150000],
            [' 25 000 ', 25000],
            ['0', 0],
        ];
    }

    #[DataProvider('isianBenar')]
    public function test_isian_rupiah_dibaca(string $isian, int $angka): void
    {
        $this->assertSame($angka, Rupiah::baca($isian));
    }

    public static function isianSalah(): array
    {
        return [
            [''], ['12a'], ['-5000'], ['150.000,50'], ['150000,5'], ['1,5'], ['1.5'],
            ['1.50.000'], ['15.0000'], ['Rp'], [','], ['12345678901'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_bukan_rupiah_bulat_ditolak(string $isian): void
    {
        $this->assertNull(Rupiah::baca($isian));
    }

    public function test_angka_bulat_diterima_apa_adanya(): void
    {
        $this->assertSame(150000, Rupiah::baca(150000));
    }
}
