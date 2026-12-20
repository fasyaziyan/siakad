<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baris rapot kosong yang terbentuk saat halaman rapot dibuka (sebelum
 * Fase 2): siswa sudah pindah kelas, lalu membuka semester lama, dan siakad
 * membuat baris rapot untuk kelas barunya di semester lama itu.
 *
 * Sebuah baris rapot dianggap kosong hanya kalau semua ini benar:
 * - siswa sudah punya riwayat di semester itu, di kelas lain;
 * - catatan wali, absensi, nilai TIK dan KKM-nya kosong;
 * - tidak ada nilai terisi untuk siswa itu di kelas dan semester baris itu.
 *
 * Baris rapot di kelas riwayatnya sendiri tidak pernah dianggap kosong,
 * walaupun belum diisi wali.
 */
class RapotKosong
{
    public static function query(): Builder
    {
        return DB::table('rapot')
            ->join('riwayat_kelas', function ($join) {
                $join->on('riwayat_kelas.id_siswa', '=', 'rapot.id_siswa')
                    ->on('riwayat_kelas.id_kuri', '=', 'rapot.id_kuri');
            })
            ->whereColumn('riwayat_kelas.id_kelas', '<>', 'rapot.id_kelas')
            ->whereRaw("TRIM(COALESCE(rapot.keterangan, '')) = ''")
            ->whereNull('rapot.sakit')
            ->whereNull('rapot.izin')
            ->whereNull('rapot.alpa')
            ->whereRaw("TRIM(COALESCE(rapot.n_tik, '')) = ''")
            ->when(Schema::hasColumn('rapot', 'kkm'), fn ($q) => $q->whereNull('rapot.kkm'))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('detnilai')
                    ->whereColumn('detnilai.id_siswa', 'rapot.id_siswa')
                    ->whereColumn('detnilai.id_kuri', 'rapot.id_kuri')
                    ->whereColumn('detnilai.id_kelas', 'rapot.id_kelas')
                    ->whereNotNull('detnilai.nilai');
            });
    }

    /** Semua kolom baris rapot kosong, ditambah kelas riwayat siswanya. */
    public static function baris()
    {
        return self::query()
            ->orderBy('rapot.id')
            ->get(['rapot.*', 'riwayat_kelas.id_kelas as kelas_riwayat']);
    }

    /**
     * Hapus baris dengan id ini, tapi hanya yang masih kosong saat dihapus
     * (baris yang sempat diisi di antara laporan dan penghapusan dilewati).
     *
     * @param  array<int>  $ids
     */
    public static function hapus(array $ids): int
    {
        $dihapus = 0;

        foreach (array_chunk($ids, 500) as $bagian) {
            DB::transaction(function () use ($bagian, &$dihapus) {
                $masihKosong = self::query()->whereIn('rapot.id', $bagian)
                    ->lockForUpdate()->pluck('rapot.id')->all();
                $dihapus += DB::table('rapot')->whereIn('id', $masihKosong)->delete();
            });
        }

        return $dihapus;
    }
}
