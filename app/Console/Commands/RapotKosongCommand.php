<?php

namespace App\Console\Commands;

use App\Support\RapotKosong;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus baris rapot kosong yang terbentuk saat siswa membuka rapot
 * semester lama setelah pindah kelas (lihat App\Support\RapotKosong).
 *
 * Tanpa opsi hanya membaca dan menampilkan laporan. Dengan --jalankan,
 * semua baris yang akan dihapus diekspor dulu ke CSV (semua kolom), lalu
 * dihapus. Data lain tidak diubah.
 */
class RapotKosongCommand extends Command
{
    protected $signature = 'siakad:rapot-kosong
        {--jalankan : Ekspor baris kosong ke CSV lalu hapus (tanpa opsi ini hanya laporan)}
        {--csv= : File CSV untuk rincian (default storage/app/rapot-kosong/rapot-kosong-WAKTU.csv saat --jalankan)}';

    protected $description = 'Cek dan hapus baris rapot kosong di kelas lain dari riwayat siswa, setelah diekspor ke CSV';

    public function handle(): int
    {
        if (! Schema::hasTable('riwayat_kelas')) {
            $this->error('Tabel riwayat_kelas belum ada. Jalankan php artisan migrate dan php artisan siakad:riwayat --jalankan dulu.');

            return self::FAILURE;
        }

        if (! DB::table('riwayat_kelas')->exists()) {
            $this->error('Riwayat kelas masih kosong. Jalankan php artisan siakad:riwayat --jalankan dulu.');

            return self::FAILURE;
        }

        $baris = RapotKosong::baris();

        $perSemester = $baris->groupBy('id_kuri')->map(function ($rows, $idKuri) {
            $label = DB::table('kurikulum')->where('id_kuri', $idKuri)->first(['tahun_ajaran', 'semester']);

            return [$label ? "{$label->tahun_ajaran} {$label->semester}" : $idKuri, $rows->count()];
        })->values()->all();

        $this->table(['Semester', 'Baris rapot kosong'], [...$perSemester, ['Total', $baris->count()]]);
        $this->line('Yang dihitung: baris rapot di kelas yang bukan kelas riwayat siswa di semester itu, tanpa catatan, absensi, KKM, dan tanpa nilai terisi di kelas itu.');

        if ($baris->isEmpty()) {
            $this->info('Tidak ada baris rapot kosong. Tidak ada yang perlu dihapus.');

            return self::SUCCESS;
        }

        $csv = $this->option('csv');
        if (! $csv && $this->option('jalankan')) {
            $folder = storage_path('app/rapot-kosong');
            if (! is_dir($folder)) {
                mkdir($folder, 0775, true);
            }
            $csv = $folder.'/rapot-kosong-'.now()->format('Ymd-His').'.csv';
        }

        if ($csv) {
            $ditulis = $this->tulisCsv($csv, $baris);
            if ($ditulis !== $baris->count()) {
                $this->error("CSV $csv hanya berisi $ditulis dari {$baris->count()} baris. Tidak ada yang dihapus.");

                return self::FAILURE;
            }
            $this->info("{$baris->count()} baris diekspor ke $csv");
        }

        if (! $this->option('jalankan')) {
            $this->info('Ini hanya laporan, belum ada yang dihapus. Jalankan dengan --jalankan untuk mengekspor ke CSV lalu menghapus.');

            return self::SUCCESS;
        }

        $dihapus = RapotKosong::hapus($baris->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->info("$dihapus baris rapot kosong dihapus. Salinannya ada di $csv");
        if ($dihapus < $baris->count()) {
            $this->warn(($baris->count() - $dihapus).' baris tidak dihapus karena sudah berubah sejak laporan dibuat.');
        }

        return self::SUCCESS;
    }

    /** Tulis semua kolom, lalu baca ulang file dan kembalikan jumlah barisnya. */
    private function tulisCsv(string $path, $baris): int
    {
        $kolom = array_keys((array) $baris->first());

        $file = fopen($path, 'w');
        if ($file === false) {
            return 0;
        }
        fputcsv($file, $kolom, escape: '');
        foreach ($baris as $row) {
            $row = (array) $row;
            fputcsv($file, array_map(fn ($k) => $row[$k], $kolom), escape: '');
        }
        fclose($file);

        $jumlah = -1;
        $file = fopen($path, 'r');
        while (fgetcsv($file, escape: '') !== false) {
            $jumlah++;
        }
        fclose($file);

        return max($jumlah, 0);
    }
}
