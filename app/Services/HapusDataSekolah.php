<?php

namespace App\Services;

use App\Models\Sekolah;
use App\Support\TabelSekolah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Hapus semua data satu sekolah yang sudah berhenti (UU PDP: data tidak
 * disimpan lebih lama dari perlu). Hanya untuk sekolah yang sudah
 * dihentikan. Semua baris dan baris sekolahnya sendiri dihapus dalam satu
 * transaksi, lalu foto siswa dan guru dihapus dari public/img.
 *
 * Log pengelola tetap ada (sekolah_id jadi kosong). Backup database lama
 * masih berisi data ini sampai backup itu terhapus sendiri.
 */
class HapusDataSekolah
{
    /** @return array<string, int> jumlah baris yang dihapus per tabel */
    public function hapus(Sekolah $sekolah): array
    {
        if ($sekolah->aktif) {
            throw new RuntimeException('Sekolah yang masih aktif tidak bisa dihapus datanya. Hentikan dulu.');
        }

        $id = $sekolah->getKey();
        $foto = [];
        foreach (['siswa', 'guru'] as $tabel) {
            foreach (DB::table($tabel)->where('sekolah_id', $id)->whereNotNull('foto')->pluck('foto') as $file) {
                $foto[] = 'img/'.$tabel.'/'.basename((string) $file);
            }
        }

        $jumlah = DB::transaction(function () use ($id) {
            $jumlah = [];

            foreach (TabelSekolah::LEWAT_INDUK as $tabel => [$kolom, $induk, $kunci]) {
                if (Schema::hasTable($tabel)) {
                    $jumlah[$tabel] = DB::table($tabel)
                        ->whereIn($kolom, DB::table($induk)->where('sekolah_id', $id)->select($kunci))
                        ->delete();
                }
            }

            foreach (TabelSekolah::DENGAN_SEKOLAH_ID as $tabel) {
                if (Schema::hasTable($tabel)) {
                    $jumlah[$tabel] = DB::table($tabel)->where('sekolah_id', $id)->delete();
                }
            }

            DB::table('sekolah')->where('id', $id)->delete();

            return $jumlah;
        });

        foreach ($foto as $path) {
            [, $tabel, $file] = explode('/', $path);
            // Nama file lama (time().ext) bisa sama dengan foto sekolah lain.
            $dipakaiLain = DB::table($tabel)->where('foto', $file)->exists();
            if ($file !== 'default.png' && ! $dipakaiLain && is_file(public_path($path))) {
                @unlink(public_path($path));
            }
        }

        return $jumlah;
    }
}
