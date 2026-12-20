<?php

namespace App\Services;

use App\Models\Sekolah;
use App\Support\TabelSekolah;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Semua data satu sekolah dalam satu file ZIP: satu CSV per tabel, foto
 * siswa dan guru, dan README.txt. Untuk diserahkan ke sekolah saat berhenti
 * berlangganan atau saat sekolah meminta salinan datanya (UU PDP).
 *
 * Password dan token tidak diekspor. NIK didekripsi supaya bisa dibaca.
 */
class EksporDataSekolah
{
    /** Buat file ZIP di $tujuan (atau storage/app/ekspor) dan kembalikan path-nya. */
    public function buat(Sekolah $sekolah, ?string $tujuan = null): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum terpasang.');
        }

        $tujuan ??= storage_path('app/ekspor/'.$sekolah->slug.'-'.now()->format('Ymd-His').'.zip');
        if (! is_dir(dirname($tujuan))) {
            mkdir(dirname($tujuan), 0700, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($tujuan, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Tidak bisa membuat {$tujuan}.");
        }

        $sementara = [];
        $jumlah = [];

        try {
            $jumlah['sekolah'] = $this->tulis($zip, $sementara, 'sekolah', DB::table('sekolah')->where('id', $sekolah->getKey()));

            foreach (TabelSekolah::DENGAN_SEKOLAH_ID as $tabel) {
                if (Schema::hasTable($tabel)) {
                    $jumlah[$tabel] = $this->tulis($zip, $sementara, $tabel, DB::table($tabel)->where('sekolah_id', $sekolah->getKey()));
                }
            }

            foreach (TabelSekolah::LEWAT_INDUK as $tabel => [$kolom, $induk, $kunci]) {
                if (Schema::hasTable($tabel)) {
                    $query = DB::table($tabel)->whereIn($kolom, DB::table($induk)->where('sekolah_id', $sekolah->getKey())->select($kunci));
                    $jumlah[$tabel] = $this->tulis($zip, $sementara, $tabel, $query);
                }
            }

            $foto = $this->foto($zip, $sekolah);
            $zip->addFromString('README.txt', $this->readme($sekolah, $jumlah, $foto));
            $zip->close();
        } finally {
            foreach ($sementara as $file) {
                @unlink($file);
            }
        }

        return $tujuan;
    }

    /** Tulis satu tabel sebagai CSV (UTF-8 dengan BOM, supaya rapi di Excel). */
    private function tulis(ZipArchive $zip, array &$sementara, string $tabel, $query): int
    {
        $kolom = array_values(array_diff(Schema::getColumnListing($tabel), TabelSekolah::RAHASIA));
        $enkripsi = TabelSekolah::TERENKRIPSI[$tabel] ?? [];

        $file = tempnam(sys_get_temp_dir(), 'ekspor');
        $sementara[] = $file;
        $csv = fopen($file, 'w');
        fwrite($csv, "\xEF\xBB\xBF");
        fputcsv($csv, $kolom, ',', '"', '');

        $jumlah = 0;
        foreach ($query->select($kolom)->cursor() as $baris) {
            $baris = (array) $baris;
            foreach ($enkripsi as $k) {
                $baris[$k] = $this->dekripsi($baris[$k] ?? null);
            }
            fputcsv($csv, array_map(fn ($k) => $baris[$k] ?? null, $kolom), ',', '"', '');
            $jumlah++;
        }
        fclose($csv);

        $zip->addFile($file, 'data/'.$tabel.'.csv');

        return $jumlah;
    }

    private function dekripsi(?string $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return $nilai;
        }

        try {
            return Crypt::decryptString($nilai);
        } catch (DecryptException) {
            return '(tidak bisa didekripsi)';
        }
    }

    /** Foto siswa dan guru sekolah ini yang ada di public/img. */
    private function foto(ZipArchive $zip, Sekolah $sekolah): int
    {
        $jumlah = 0;
        foreach (['siswa', 'guru'] as $tabel) {
            $nama = DB::table($tabel)->where('sekolah_id', $sekolah->getKey())->whereNotNull('foto')->pluck('foto');
            foreach ($nama as $file) {
                $file = basename((string) $file);
                $path = public_path('img/'.$tabel.'/'.$file);
                if ($file !== '' && $file !== 'default.png' && is_file($path)) {
                    $zip->addFile($path, 'foto/'.$tabel.'/'.$file);
                    $jumlah++;
                }
            }
        }

        return $jumlah;
    }

    private function readme(Sekolah $sekolah, array $jumlah, int $foto): string
    {
        $baris = [
            "Data {$sekolah->nama} dari siakad",
            'Dibuat '.now()->format('d-m-Y H:i').' ('.config('app.timezone').')',
            '',
            'Isi:',
            '- data/*.csv: satu file per tabel, UTF-8, dipisah koma. Baris pertama nama kolom.',
            '- foto/siswa dan foto/guru: foto profil.',
            '',
            'Password dan token login tidak ikut diekspor. NIK siswa sudah didekripsi.',
            'File ini berisi data pribadi siswa (anak). Simpan di tempat yang aman',
            'dan hapus salinannya kalau sudah tidak diperlukan.',
            '',
            'Jumlah baris:',
        ];
        foreach ($jumlah as $tabel => $n) {
            $baris[] = "- {$tabel}: {$n}";
        }
        $baris[] = "- foto: {$foto}";

        return implode("\r\n", $baris)."\r\n";
    }
}
