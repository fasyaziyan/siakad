<?php

namespace App\Console\Commands;

use App\Services\Backup;
use App\Services\BackupLuar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Uji pengaturan penyimpanan luar, atau unggah ulang satu folder backup
 * harian yang sudah ada (bawaannya yang terbaru).
 */
class BackupLuarCommand extends Command
{
    protected $signature = 'siakad:backup-luar {--uji : Hanya uji tulis, baca dan hapus satu file kecil} {--tanggal= : Folder backup yang diunggah (YYYY-MM-DD), bawaannya yang terbaru}';

    protected $description = 'Uji penyimpanan luar atau unggah ulang backup harian ke sana';

    public function handle(BackupLuar $luar): int
    {
        if (! BackupLuar::aktif()) {
            $this->error('Penyimpanan luar belum diatur. Isi SIAKAD_BACKUP_S3_BUCKET dan lainnya, lihat docs/operasional.md.');

            return self::FAILURE;
        }

        try {
            if ($this->option('uji')) {
                $luar->uji();
                $this->info('Penyimpanan luar bisa ditulis, dibaca dan dihapus.');

                return self::SUCCESS;
            }

            $folder = $this->folder();
            if ($folder === null) {
                $this->error('Belum ada folder backup untuk diunggah. Jalankan php artisan siakad:backup dulu.');

                return self::FAILURE;
            }

            foreach ($luar->unggah($folder) as $path) {
                $this->line('  '.$path);
            }
        } catch (Throwable $e) {
            report($e);
            $this->error('Gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Salinan terenkripsi '.basename($folder).' sudah ada di penyimpanan luar.');

        return self::SUCCESS;
    }

    private function folder(): ?string
    {
        if ($tanggal = $this->option('tanggal')) {
            $folder = Backup::folder().'/'.$tanggal;

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) && is_dir($folder) ? $folder : null;
        }

        if (! is_dir(Backup::folder())) {
            return null;
        }

        return collect(File::directories(Backup::folder()))
            ->filter(fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', basename($d)) && File::files($d) !== [])
            ->sort()->last();
    }
}
