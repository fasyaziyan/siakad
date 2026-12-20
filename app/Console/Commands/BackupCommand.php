<?php

namespace App\Console\Commands;

use App\Services\Backup;
use App\Support\SekolahAktif;
use Illuminate\Console\Command;

/**
 * Backup harian (dijadwalkan pukul 02.00): seluruh database dan satu ZIP
 * data per sekolah aktif. Lihat docs/operasional.md.
 */
class BackupCommand extends Command
{
    protected $signature = 'siakad:backup {--tanpa-database : Lewati salinan database} {--tanpa-sekolah : Lewati ZIP data per sekolah}';

    protected $description = 'Backup database dan data tiap sekolah aktif, lalu hapus backup lama';

    public function handle(Backup $backup): int
    {
        // Backup selalu membaca semua sekolah.
        SekolahAktif::set(null);

        $hasil = $backup->jalankan(! $this->option('tanpa-database'), ! $this->option('tanpa-sekolah'));

        foreach ($hasil['file'] as $file) {
            $this->line('  '.$file.' ('.number_format(filesize($file) / 1024, 0, ',', '.').' KB)');
        }
        foreach ($hasil['gagal'] as $pesan) {
            $this->error('  Gagal: '.$pesan);
        }

        if ($hasil['gagal'] !== []) {
            $this->error('Backup tidak lengkap. Lihat menu Error di halaman pengelola.');

            return self::FAILURE;
        }

        $this->info('Backup selesai di '.$hasil['folder'].'. Disimpan '.Backup::hari().' hari.');

        return self::SUCCESS;
    }
}
