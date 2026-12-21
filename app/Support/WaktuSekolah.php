<?php

namespace App\Support;

use App\Models\Sekolah;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Tanggal dan jam menurut zona waktu sekolah (WIB, WITA atau WIT).
 *
 * Aplikasi dan database memakai UTC, jadi today() dan now() menghasilkan
 * tanggal UTC: dari jam 00.00 sampai 07.00 WIB, today() masih kemarin. Pakai
 * kelas ini untuk semua "hari ini" yang dilihat sekolah (presensi,
 * langganan, pengumuman, jadwal input nilai) dan untuk waktu yang
 * ditampilkan.
 *
 * Tanpa sekolah (halaman pengelola, perintah artisan) dipakai zona bawaan
 * config('siakad.zona_waktu').
 */
final class WaktuSekolah
{
    /** Zona waktu sekolah ini, sekolah yang dibuka, atau zona bawaan. */
    public static function zona(?Sekolah $sekolah = null): string
    {
        $zona = ($sekolah ?? SekolahAktif::get())?->zona_waktu;

        return is_string($zona) && $zona !== '' ? $zona : self::bawaan();
    }

    public static function bawaan(): string
    {
        return (string) config('siakad.zona_waktu', 'Asia/Jakarta') ?: 'Asia/Jakarta';
    }

    /** Waktu sekarang di zona sekolah, untuk ditampilkan atau dibandingkan dengan jam yang diketik sekolah. */
    public static function sekarang(?Sekolah $sekolah = null): CarbonImmutable
    {
        return CarbonImmutable::now(self::zona($sekolah));
    }

    /**
     * Tanggal hari ini di sekolah, sebagai tanggal tanpa jam di zona aplikasi
     * (jam 00.00), supaya bisa dibandingkan dengan tanggal dari form dan
     * kolom date di database seperti today().
     */
    public static function hariIni(?Sekolah $sekolah = null): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', self::sekarang($sekolah)->toDateString());
    }

    /** Waktu dari database (UTC) dalam zona sekolah, untuk ditampilkan. */
    public static function tampil(?CarbonInterface $waktu, ?Sekolah $sekolah = null): ?CarbonInterface
    {
        return $waktu?->copy()->setTimezone(self::zona($sekolah));
    }
}
