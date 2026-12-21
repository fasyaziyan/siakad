<?php

namespace App\Console\Commands;

use App\Services\NotifikasiOrtu;
use App\Support\PengirimPush;
use App\Support\SekolahAktif;
use Illuminate\Console\Command;

/**
 * Kirim notifikasi HP (web push) dan email orang tua yang menunggu
 * (dijadwalkan tiap menit). Notifikasi HP hanya kalau kunci SIAKAD_PUSH_*
 * diisi, email hanya kalau SIAKAD_NOTIFIKASI_EMAIL=true; notifikasi tetap
 * tampil di halaman orang tua. Lihat docs/notifikasi-ortu.md.
 */
class KirimNotifikasiCommand extends Command
{
    protected $signature = 'siakad:kirim-notifikasi {--batas= : Paling banyak sekian email (bawaan SIAKAD_NOTIFIKASI_EMAIL_PER_MENIT)}';

    protected $description = 'Kirim notifikasi HP dan email orang tua yang menunggu';

    public function handle(NotifikasiOrtu $notifikasi): int
    {
        SekolahAktif::set(null);

        if (PengirimPush::aktif()) {
            $hasil = $notifikasi->kirimPush((int) config('siakad.notifikasi.push.per_menit', 200));
            if (array_sum($hasil) > 0) {
                $this->line("Notifikasi HP terkirim {$hasil['terkirim']}, gagal {$hasil['gagal']}, dilewati {$hasil['dilewati']}.");
            }
        }

        if (config('siakad.notifikasi.email')) {
            $batas = (int) ($this->option('batas') ?? config('siakad.notifikasi.email_per_menit', 20));
            $hasil = $notifikasi->kirimEmail($batas);
            if (array_sum($hasil) > 0) {
                $this->line("Email terkirim {$hasil['terkirim']}, gagal {$hasil['gagal']}, dilewati {$hasil['dilewati']}.");
            }
        }

        return self::SUCCESS;
    }
}
