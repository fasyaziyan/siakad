<?php

namespace App\Support;

/**
 * Kode sekali pakai berbasis waktu (TOTP, RFC 6238) untuk verifikasi dua
 * langkah: 6 angka, berganti tiap 30 detik, HMAC-SHA1. Cocok dengan Google
 * Authenticator, Microsoft Authenticator, Aegis dan aplikasi sejenis.
 *
 * Kunci rahasia ditulis dalam base32 (RFC 4648) seperti yang diminta
 * aplikasi authenticator saat kunci dimasukkan manual.
 */
final class Totp
{
    public const DIGIT = 6;

    public const DETIK = 30;

    private const ABJAD = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Kunci rahasia baru: 20 bita acak (160 bit) dalam base32, 32 huruf. */
    public static function rahasiaBaru(): string
    {
        return self::base32(random_bytes(20));
    }

    /** Nomor langkah waktu (kelipatan 30 detik sejak 1970) untuk detik itu. */
    public static function langkah(?int $detik = null): int
    {
        return intdiv($detik ?? time(), self::DETIK);
    }

    /** Kode untuk langkah waktu itu. */
    public static function kode(string $rahasia, int $langkah): string
    {
        $hash = hash_hmac('sha1', pack('J', $langkah), self::dariBase32($rahasia), true);
        $geser = ord($hash[19]) & 0x0F;
        $angka = ((ord($hash[$geser]) & 0x7F) << 24)
            | (ord($hash[$geser + 1]) << 16)
            | (ord($hash[$geser + 2]) << 8)
            | ord($hash[$geser + 3]);

        return str_pad((string) ($angka % 10 ** self::DIGIT), self::DIGIT, '0', STR_PAD_LEFT);
    }

    /**
     * Cek kode yang diketik. Kode dari satu langkah sebelum atau sesudahnya
     * juga diterima, karena jam HP bisa sedikit meleset. Kode dari langkah
     * yang sama atau lebih lama dari $sudahDipakai ditolak, supaya satu kode
     * tidak bisa dipakai dua kali.
     *
     * @return int|null langkah waktu kode yang cocok
     */
    public static function cek(string $rahasia, string $kode, ?int $sudahDipakai = null, ?int $detik = null): ?int
    {
        $kode = preg_replace('/\s+/', '', $kode) ?? '';
        if (! preg_match('/^\d{'.self::DIGIT.'}$/', $kode)) {
            return null;
        }

        $sekarang = self::langkah($detik);
        foreach ([$sekarang, $sekarang - 1, $sekarang + 1] as $langkah) {
            if ($sudahDipakai !== null && $langkah <= $sudahDipakai) {
                continue;
            }
            if (hash_equals(self::kode($rahasia, $langkah), $kode)) {
                return $langkah;
            }
        }

        return null;
    }

    /** Alamat otpauth:// untuk aplikasi authenticator. */
    public static function uri(string $rahasia, string $akun, string $penerbit = 'Siakad'): string
    {
        return 'otpauth://totp/'.rawurlencode($penerbit.':'.$akun)
            .'?secret='.$rahasia.'&issuer='.rawurlencode($penerbit)
            .'&algorithm=SHA1&digits='.self::DIGIT.'&period='.self::DETIK;
    }

    /** Kunci dikelompokkan per 4 huruf supaya mudah diketik. */
    public static function tampil(string $rahasia): string
    {
        return trim(chunk_split($rahasia, 4, ' '));
    }

    public static function base32(string $bita): string
    {
        $bit = '';
        foreach (str_split($bita) as $c) {
            $bit .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }

        $hasil = '';
        foreach (str_split($bit, 5) as $potong) {
            $hasil .= self::ABJAD[bindec(str_pad($potong, 5, '0'))];
        }

        return $hasil;
    }

    public static function dariBase32(string $teks): string
    {
        $teks = strtoupper(preg_replace('/[\s=]+/', '', $teks) ?? '');
        $bit = '';
        foreach (str_split($teks) as $c) {
            $posisi = strpos(self::ABJAD, $c);
            if ($posisi === false) {
                continue;
            }
            $bit .= str_pad(decbin($posisi), 5, '0', STR_PAD_LEFT);
        }

        $hasil = '';
        foreach (str_split($bit, 8) as $byte) {
            if (strlen($byte) === 8) {
                $hasil .= chr(bindec($byte));
            }
        }

        return $hasil;
    }
}
