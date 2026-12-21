<?php

namespace App\Support;

/**
 * Uang dalam rupiah bulat (tanpa sen): format tampilan, baca isian
 * ("150.000", "Rp 150.000" atau "150000") dan terbilang untuk kuitansi.
 */
final class Rupiah
{
    public static function format(int $nominal): string
    {
        return 'Rp '.number_format($nominal, 0, ',', '.');
    }

    /** Isian rupiah jadi angka. Titik, koma, spasi dan "Rp" diabaikan. Null kalau bukan angka. */
    public static function baca(mixed $isian): ?int
    {
        if (is_int($isian)) {
            return $isian;
        }
        $bersih = preg_replace('/[\s.,]|rp/i', '', (string) $isian);

        return $bersih !== '' && ctype_digit($bersih) && strlen($bersih) <= 10 ? (int) $bersih : null;
    }

    /** 1250000 -> "satu juta dua ratus lima puluh ribu rupiah". */
    public static function terbilang(int $nominal): string
    {
        return $nominal === 0 ? 'nol rupiah' : trim(self::kata($nominal)).' rupiah';
    }

    private static function kata(int $n): string
    {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        return match (true) {
            $n === 0 => '',
            $n < 12 => ' '.$satuan[$n],
            $n < 20 => self::kata($n - 10).' belas',
            $n < 100 => self::kata(intdiv($n, 10)).' puluh'.self::kata($n % 10),
            $n < 200 => ' seratus'.self::kata($n - 100),
            $n < 1000 => self::kata(intdiv($n, 100)).' ratus'.self::kata($n % 100),
            $n < 2000 => ' seribu'.self::kata($n - 1000),
            $n < 1000000 => self::kata(intdiv($n, 1000)).' ribu'.self::kata($n % 1000),
            $n < 1000000000 => self::kata(intdiv($n, 1000000)).' juta'.self::kata($n % 1000000),
            default => self::kata(intdiv($n, 1000000000)).' miliar'.self::kata($n % 1000000000),
        };
    }

    /** Nama bulan bahasa Indonesia, 1 sampai 12. */
    public const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
}
