<?php

namespace App\Support;

/**
 * Uang dalam rupiah bulat (tanpa sen): format tampilan, baca isian
 * ("150.000", "Rp 150.000", "150000" atau "150.000,00") dan terbilang untuk kuitansi.
 */
final class Rupiah
{
    public static function format(int $nominal): string
    {
        return 'Rp '.number_format($nominal, 0, ',', '.');
    }

    /**
     * Isian rupiah jadi angka bulat. Diterima: "150000", "150.000",
     * "Rp 150.000", "150,000" dan sen nol di belakang ("150.000,00",
     * "150000.00"). Null kalau bukan angka, kalau ada sen selain nol
     * ("150.000,50") atau kalau titik ribuannya salah tempat ("1.50.000"),
     * supaya isian seperti itu ditanyakan ulang, bukan dibaca 100 kali lipat.
     */
    public static function baca(mixed $isian): ?int
    {
        if (is_int($isian)) {
            return $isian;
        }
        $teks = preg_replace('/\s+|rp\.?/i', '', (string) $isian);

        // Sen di belakang (satu atau dua angka setelah koma atau titik terakhir).
        if (preg_match('/^(.+)[.,](\d{1,2})$/', $teks, $m)) {
            if ((int) $m[2] !== 0) {
                return null;
            }
            $teks = $m[1];
        }

        // Angka polos, atau dikelompokkan per tiga angka dengan titik atau koma.
        if (! preg_match('/^(\d+|\d{1,3}([.,]\d{3})+)$/', $teks)) {
            return null;
        }
        $bersih = str_replace(['.', ','], '', $teks);

        return strlen($bersih) <= 10 ? (int) $bersih : null;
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
