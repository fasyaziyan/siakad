<?php

namespace App\Console\Commands;

use App\Services\NotifikasiOrtu;
use App\Support\SekolahAktif;
use Illuminate\Console\Command;

/**
 * Kirim email notifikasi orang tua yang menunggu (dijadwalkan tiap menit).
 * Tanpa SIAKAD_NOTIFIKASI_EMAIL=true tidak ada yang dikirim; notifikasi tetap
 * tampil di halaman orang tua. Lihat docs/notifikasi-ortu.md.
 */
class KirimNotifikasiCommand extends Command
{
    protected $signature = 'siakad:kirim-notifikasi {--batas= : Paling banyak sekian email (bawaan SIAKAD_NOTIFIKASI_EMAIL_PER_MENIT)}';

    protected $description = 'Kirim email notifikasi orang tua yang menunggu';

    public function handle(NotifikasiOrtu $notifikasi): int
    {
        SekolahAktif::set(null);

        if (! config('siakad.notifikasi.email')) {
            return self::SUCCESS;
        }

        $batas = (int) ($this->option('batas') ?? config('siakad.notifikasi.email_per_menit', 20));
        $hasil = $notifikasi->kirimEmail($batas);

        if (array_sum($hasil) > 0) {
            $this->line("Email terkirim {$hasil['terkirim']}, gagal {$hasil['gagal']}, dilewati {$hasil['dilewati']}.");
        }

        return self::SUCCESS;
    }
}
