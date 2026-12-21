<?php

namespace App\Console\Commands;

use App\Support\FotoProfil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Pindahkan foto siswa dan guru dari folder lama di public (bisa dibuka
 * tanpa login) ke folder foto di luar public (FotoProfil). Hanya foto yang
 * masih dipakai di kolom foto yang dipindah. File lain dibiarkan dan
 * didaftar, supaya bisa dicek dan dihapus dengan tangan.
 *
 * Aman dijalankan berkali-kali.
 */
class PindahFotoCommand extends Command
{
    protected $signature = 'siakad:pindah-foto
        {--dari= : Folder sumber berisi subfolder siswa/ dan guru/ (bawaan: public/img)}
        {--salin : Salin saja, jangan hapus file di folder sumber}';

    protected $description = 'Pindahkan foto siswa dan guru dari public/img ke folder foto yang butuh login';

    public function handle(): int
    {
        $dari = rtrim((string) ($this->option('dari') ?: public_path('img')), '/');
        $hasil = [];

        foreach (FotoProfil::JENIS as $jenis) {
            $sumber = $dari.'/'.$jenis;
            $tujuan = FotoProfil::folder($jenis);
            $dipakai = DB::table($jenis)->whereNotNull('foto')->pluck('foto')
                ->map(fn ($f) => FotoProfil::nama($f))->filter()->flip();

            $pindah = 0;
            $sudahAda = 0;
            $tidakDipakai = [];

            if (is_dir($sumber)) {
                File::ensureDirectoryExists($tujuan, 0750);

                foreach (File::files($sumber) as $file) {
                    $nama = $file->getFilename();
                    if (! $dipakai->has($nama)) {
                        if ($nama !== FotoProfil::TANPA_FOTO && ! str_starts_with($nama, '.')) {
                            $tidakDipakai[] = $nama;
                        }

                        continue;
                    }

                    if (is_file($tujuan.'/'.$nama)) {
                        $sudahAda++;
                    } else {
                        File::copy($file->getPathname(), $tujuan.'/'.$nama);
                        $pindah++;
                    }

                    if (! $this->option('salin')) {
                        File::delete($file->getPathname());
                    }
                }
            }

            $hilang = $dipakai->keys()->filter(fn ($nama) => FotoProfil::path($jenis, $nama) === null)->values();
            $hasil[] = [$jenis, $pindah, $sudahAda, count($tidakDipakai), $hilang->count()];

            if ($tidakDipakai !== []) {
                $this->warn("Foto {$jenis} di {$sumber} yang tidak dipakai siapa pun (dibiarkan): ".implode(', ', $tidakDipakai));
            }
            if ($hilang->isNotEmpty()) {
                $this->warn("Foto {$jenis} yang tercatat di database tapi filenya tidak ada: ".$hilang->implode(', '));
            }
        }

        $this->table(['Jenis', 'Dipindah', 'Sudah ada', 'Tidak dipakai', 'File tidak ada'], $hasil);
        $this->info('Folder foto: '.FotoProfil::folder());

        return self::SUCCESS;
    }
}
