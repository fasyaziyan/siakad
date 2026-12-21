<?php

namespace App\Console\Commands;

use App\Models\Sekolah;
use App\Services\NotifikasiOrtu;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Illuminate\Console\Command;

/**
 * Pengingat tagihan untuk orang tua (modul notifikasi dan keuangan).
 * Dijadwalkan tiap jam; tiap sekolah diproses sekali sehari pada jam
 * SIAKAD_NOTIFIKASI_JAM menurut zona waktu sekolah itu. Menjalankan ulang di
 * hari yang sama tidak mengirim dua kali. Lihat docs/notifikasi-ortu.md.
 */
class PengingatTagihanCommand extends Command
{
    protected $signature = 'siakad:pengingat-tagihan {--sekolah= : Slug satu sekolah} {--sekarang : Jalankan sekarang tanpa menunggu jamnya}';

    protected $description = 'Buat pengingat tagihan orang tua (tagihan baru, jatuh tempo, lewat jatuh tempo)';

    public function handle(NotifikasiOrtu $notifikasi): int
    {
        SekolahAktif::set(null);
        $jam = (int) config('siakad.notifikasi.jam_pengingat', 7);

        $sekolah = Sekolah::where('aktif', true)
            ->when($this->option('sekolah'), fn ($q, $slug) => $q->where('slug', $slug))
            ->get();

        $total = 0;
        foreach ($sekolah as $s) {
            if (! $this->option('sekarang') && WaktuSekolah::sekarang($s)->hour !== $jam) {
                continue;
            }
            $baru = $notifikasi->pengingatTagihan($s);
            $total += $baru;
            if ($baru > 0) {
                $this->line("  {$s->nama}: {$baru} pengingat");
            }
        }

        if ($total > 0 || $this->option('sekarang')) {
            $this->info("Pengingat tagihan baru: {$total}.");
        }

        return self::SUCCESS;
    }
}
