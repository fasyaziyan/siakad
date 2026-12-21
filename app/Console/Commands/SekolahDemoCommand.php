<?php

namespace App\Console\Commands;

use App\Services\SekolahDemo;
use App\Support\PasswordAwal;
use Illuminate\Console\Command;
use Throwable;

/**
 * Buat atau reset sekolah demo (SMP Contoh Siakad) untuk presentasi ke calon
 * sekolah. Dijadwalkan tiap malam kalau SIAKAD_DEMO=true.
 */
class SekolahDemoCommand extends Command
{
    protected $signature = 'siakad:demo {--password= : Password semua akun demo (bawaan: SIAKAD_DEMO_PASSWORD, atau acak)}';

    protected $description = 'Buat atau reset sekolah demo dengan data contoh';

    public function handle(SekolahDemo $demo): int
    {
        $password = $this->option('password') ?: config('siakad.demo.password') ?: PasswordAwal::buat();

        try {
            ['sekolah' => $sekolah, 'akun' => $akun] = $demo->siapkan($password);
        } catch (Throwable $e) {
            report($e);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Sekolah demo {$sekolah->nama} siap di ".($sekolah->host() ?? 'alamat server ini (slug '.$sekolah->slug.')').'.');
        $this->table(['Peran', 'Login', 'Password', 'Nama'], array_map(fn ($a) => [$a['peran'], $a['login'], $a['password'], $a['nama']], $akun));
        if (! $this->option('password') && ! config('siakad.demo.password')) {
            $this->warn('Password dibuat acak. Isi SIAKAD_DEMO_PASSWORD di .env supaya tetap sama setelah reset tiap malam.');
        }

        return self::SUCCESS;
    }
}
