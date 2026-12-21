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
        $foto = $this->daftarFoto($id);

        $jumlah = DB::transaction(function () use ($id) {
            $jumlah = $this->hapusBaris($id);
            DB::table('sekolah')->where('id', $id)->delete();

            return $jumlah;
        });

        $this->hapusFoto($foto);

        return $jumlah;
    }

    /**
     * Kosongkan semua data sekolah tapi biarkan baris sekolahnya (dan
     * pengaturannya). Dipakai untuk mereset sekolah demo.
     *
     * @return array<string, int>
     */
    public function kosongkan(Sekolah $sekolah): array
    {
        $id = $sekolah->getKey();
        $foto = $this->daftarFoto($id);
        $jumlah = DB::transaction(fn () => $this->hapusBaris($id));
        $this->hapusFoto($foto);

        return $jumlah;
    }

    /** @return list<string> */
    private function daftarFoto(int $id): array
    {
        $foto = [];
        foreach (['siswa', 'guru'] as $tabel) {
            foreach (DB::table($tabel)->where('sekolah_id', $id)->whereNotNull('foto')->pluck('foto') as $file) {
                $foto[] = 'img/'.$tabel.'/'.basename((string) $file);
            }
        }

        return $foto;
    }

    /** @return array<string, int> */
    private function hapusBaris(int $id): array
    {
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

        return $jumlah;
    }

    /** @param list<string> $foto */
    private function hapusFoto(array $foto): void
    {
        foreach ($foto as $path) {
            [, $tabel, $file] = explode('/', $path);
            // Nama file lama (time().ext) bisa sama dengan foto sekolah lain.
            $dipakaiLain = DB::table($tabel)->where('foto', $file)->exists();
            if ($file !== 'default.png' && ! $dipakaiLain && is_file(public_path($path))) {
                @unlink(public_path($path));
            }
        }
    }
}
