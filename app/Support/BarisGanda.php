<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baris ganda di detnilai dan rapot: lebih dari satu baris untuk kunci yang
 * seharusnya unik. Dipakai oleh migration unique index (untuk berhenti kalau
 * masih ada baris ganda) dan oleh perintah siakad:baris-ganda.
 *
 * Kunci yang sama dipakai unique index-nya:
 * - detnilai: satu nilai per siswa, mapel dan kurikulum.
 * - rapot: satu rapot per siswa, kelas dan kurikulum.
 */
class BarisGanda
{
    public const KUNCI = [
        'detnilai' => ['id_siswa', 'id_mapel', 'id_kuri'],
        'rapot' => ['id_siswa', 'id_kelas', 'id_kuri'],
    ];

    /**
     * Kolom kunci tabel ini di database sekarang. Sebelum migration ID
     * internal (2026_12_25) kolom siswanya masih bernama nisn; migration
     * unique index yang lebih lama memakai nama itu.
     *
     * @return list<string>
     */
    public static function kunci(string $tabel): array
    {
        $kunci = self::KUNCI[$tabel];
        if (! Schema::hasColumn($tabel, 'id_siswa')) {
            $kunci[0] = 'nisn';
        }

        return $kunci;
    }

    public const NAMA_INDEX = [
        'detnilai' => 'detnilai_nisn_id_mapel_id_kuri_unique',
        'rapot' => 'rapot_nisn_id_kelas_id_kuri_unique',
    ];

    /**
     * Kelompok kunci yang punya lebih dari satu baris, dengan jumlah barisnya.
     * Baris yang salah satu kolom kuncinya NULL dilewati, karena unique index
     * tidak menganggap NULL sama dengan NULL.
     */
    public static function kelompok(string $tabel): Collection
    {
        $kunci = self::kunci($tabel);

        $query = DB::table($tabel)->select($kunci)->selectRaw('COUNT(*) as jumlah');
        foreach ($kunci as $kolom) {
            $query->whereNotNull($kolom);
        }

        return $query->groupBy($kunci)->havingRaw('COUNT(*) > 1')->orderBy($kunci[0])->get();
    }

    /**
     * Semua baris dalam satu kelompok, yang dipertahankan lebih dulu: yang
     * terakhir diubah (updated_at terbaru), lalu id terbesar.
     */
    public static function barisKelompok(string $tabel, object $kelompok): Collection
    {
        $query = DB::table($tabel);
        foreach (self::kunci($tabel) as $kolom) {
            $query->where($kolom, $kelompok->{$kolom});
        }

        return $query->orderByRaw('updated_at IS NULL')->orderByDesc('updated_at')->orderByDesc('id')->get();
    }

    /** Jumlah kelompok ganda per tabel, misalnya ['detnilai' => 2, 'rapot' => 0]. */
    public static function ringkasan(): array
    {
        $hasil = [];
        foreach (array_keys(self::KUNCI) as $tabel) {
            $hasil[$tabel] = self::kelompok($tabel)->count();
        }

        return $hasil;
    }
}
