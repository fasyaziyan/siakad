<?php

namespace App\Console\Commands;

use App\Services\SandiBackup;
use Illuminate\Console\Command;
use RuntimeException;

/** Buka (dekripsi) satu file .enc yang diunduh dari penyimpanan luar. */
class BackupBukaCommand extends Command
{
    protected $signature = 'siakad:backup-buka {file : File .enc dari penyimpanan luar} {tujuan? : Nama file hasil, bawaannya nama file tanpa .enc} {--kunci= : Kunci kalau berbeda dari SIAKAD_BACKUP_KUNCI}';

    protected $description = 'Buka file backup terenkripsi dari penyimpanan luar';

    public function handle(SandiBackup $sandi): int
    {
        $file = $this->argument('file');
        $tujuan = $this->argument('tujuan') ?: preg_replace('/\.enc$/', '', $file);
        if ($tujuan === $file) {
            $tujuan .= '.buka';
        }
        if (file_exists($tujuan)) {
            $this->error("{$tujuan} sudah ada. Pilih nama lain.");

            return self::FAILURE;
        }

        try {
            $sandi->dekripsi($file, $tujuan, SandiBackup::kunci($this->option('kunci')));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Berhasil dibuka ke {$tujuan}.");

        return self::SUCCESS;
    }
}
