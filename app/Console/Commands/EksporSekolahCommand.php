<?php

namespace App\Console\Commands;

use App\Models\LogPengelola;
use App\Models\Sekolah;
use App\Services\EksporDataSekolah;
use Illuminate\Console\Command;

/**
 * Ekspor semua data satu sekolah ke file ZIP (sama dengan tombol Ekspor data
 * di halaman pengelola).
 */
class EksporSekolahCommand extends Command
{
    protected $signature = 'siakad:ekspor-sekolah {slug : Slug sekolah} {--ke= : Path file ZIP tujuan}';

    protected $description = 'Ekspor semua data satu sekolah ke file ZIP (CSV per tabel dan foto)';

    public function handle(EksporDataSekolah $ekspor): int
    {
        $sekolah = Sekolah::where('slug', strtolower((string) $this->argument('slug')))->first();
        if (! $sekolah) {
            $this->error('Sekolah dengan slug itu tidak ada. Lihat php artisan siakad:sekolah.');

            return self::FAILURE;
        }

        $path = $ekspor->buat($sekolah, $this->option('ke') ?: null);
        LogPengelola::catat(LogPengelola::EKSPOR_DATA, $sekolah, ['keterangan' => basename($path).' (dari terminal server)']);
        $this->info("Data {$sekolah->nama} diekspor ke {$path}");
        $this->line('File ini berisi data pribadi siswa. Simpan di tempat yang aman.');

        return self::SUCCESS;
    }
}
