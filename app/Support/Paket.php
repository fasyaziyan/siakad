<?php

namespace App\Support;

use App\Models\Sekolah;

/**
 * Paket langganan sekolah (sekolah.paket) dan modul yang termasuk di dalamnya.
 *
 * Sekolah yang paketnya kosong, atau masih berisi teks bebas dari sebelum
 * paket dibatasi, boleh memakai semua modul. Jadi sekolah yang sudah berjalan
 * tidak berubah sampai pengelola memilih paketnya.
 */
final class Paket
{
    public const RAPOR = 'rapor';
    public const LENGKAP = 'lengkap';

    public const NAMA = [
        self::RAPOR => 'Rapor',
        self::LENGKAP => 'Lengkap',
    ];

    /** Modul tiap paket. Fitur inti (data, nilai, rapor) ada di semua paket. */
    private const MODUL = [
        self::RAPOR => ['pengumuman'],
        self::LENGKAP => ['presensi', 'pengumuman', 'ortu', 'keuangan', 'tabungan', 'notifikasi'],
    ];

    /** Apakah modul termasuk paket sekolah itu. */
    public static function termasuk(string $modul, ?Sekolah $sekolah): bool
    {
        $isi = self::MODUL[$sekolah?->paket] ?? null;

        return $isi === null || in_array($modul, $isi, true);
    }

    /** Nama paket untuk ditampilkan; teks bebas lama tampil apa adanya. */
    public static function nama(?string $paket): ?string
    {
        return self::NAMA[$paket] ?? ($paket ?: null);
    }

    /** Nama modul yang termasuk paket, untuk keterangan di halaman pengelola. */
    public static function namaModul(string $paket): string
    {
        return implode(', ', array_map(fn ($m) => ModulSekolah::MODUL[$m], self::MODUL[$paket]));
    }
}
