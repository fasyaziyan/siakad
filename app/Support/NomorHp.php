<?php

namespace App\Support;

/**
 * Nomor HP Indonesia dalam satu bentuk: hanya angka, diawali 08. "+62
 * 812-3456-789", "62812..." dan "0812 3456 789" menjadi "08123456789".
 * Dipakai untuk login dan akun orang tua.
 */
final class NomorHp
{
    /** Bentuk baku, atau null kalau bukan nomor HP Indonesia (10 sampai 14 angka, diawali 08). */
    public static function normalkan(?string $nomor): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);
        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '0'.$angka;
        }

        return preg_match('/^08\d{8,12}$/', $angka) ? $angka : null;
    }

    /** Bentuk internasional tanpa plus untuk tautan wa.me: 0812... menjadi 62812... Null kalau bukan nomor HP. */
    public static function internasional(?string $nomor): ?string
    {
        $baku = self::normalkan($nomor);

        return $baku === null ? null : '62'.substr($baku, 1);
    }

    /** Untuk tampilan, misalnya 0812-3456-789. */
    public static function tampil(?string $nomor): string
    {
        $nomor = (string) $nomor;

        return strlen($nomor) < 8 ? $nomor : substr($nomor, 0, 4).'-'.substr($nomor, 4, 4).'-'.substr($nomor, 8);
    }
}
