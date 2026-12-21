<?php

namespace App\Console\Commands;

use App\Services\SandiBackup;
use Illuminate\Console\Command;

/** Buat kunci enkripsi baru untuk salinan backup di luar server. */
class BackupKunciCommand extends Command
{
    protected $signature = 'siakad:backup-kunci';

    protected $description = 'Buat kunci enkripsi untuk salinan backup di penyimpanan luar';

    public function handle(): int
    {
        if (filled(config('siakad.backup.kunci'))) {
            $this->warn('SIAKAD_BACKUP_KUNCI sudah diisi. Kalau kuncinya diganti, backup lama di penyimpanan luar hanya bisa dibuka dengan kunci lama.');
        }

        $this->line('Tambahkan baris ini ke .env, lalu jalankan php artisan config:cache:');
        $this->newLine();
        $this->line('SIAKAD_BACKUP_KUNCI='.SandiBackup::kunciBaru());
        $this->newLine();
        $this->warn('Simpan juga kunci ini di luar server (misalnya password manager). Tanpa kunci ini backup di penyimpanan luar tidak bisa dibuka.');

        return self::SUCCESS;
    }
}
