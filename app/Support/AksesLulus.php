<?php

namespace App\Support;

use App\Models\Siswa;
use Carbon\CarbonImmutable;

/**
 * Siswa yang sudah lulus atau keluar, dan orang tuanya, masih bisa membuka
 * dan mencetak rapor yang sudah terbit selama masa yang diatur sekolah di
 * Pengaturan Rapor (bawaan 1 tahun sejak tanggal lulus atau keluar). Hanya
 * baca: presensi, tagihan, tabungan dan halaman lain tetap tertutup.
 *
 * Siswa lulus atau keluar tanpa tanggal (data sebelum status siswa dicatat)
 * tidak mendapat akses ini; admin dan wali kelas tetap bisa mencetak
 * rapornya.
 */
final class AksesLulus
{
    /** Hari terakhir rapor siswa ini masih bisa dibuka, atau null kalau tidak bisa. */
    public static function sampai(Siswa $siswa): ?CarbonImmutable
    {
        if ($siswa->isAktif() || $siswa->tanggal_keluar === null) {
            return null;
        }

        $bulan = PengaturanRapor::untuk()->aksesLulus();
        if ($bulan <= 0) {
            return null;
        }

        return CarbonImmutable::parse($siswa->tanggal_keluar->toDateString())->addMonthsNoOverflow($bulan);
    }

    /** Siswa lulus atau keluar yang rapornya masih bisa dibuka hari ini. */
    public static function berlaku(Siswa $siswa): bool
    {
        $sampai = self::sampai($siswa);

        return $sampai !== null && WaktuSekolah::hariIni()->toDateString() <= $sampai->toDateString();
    }
}
