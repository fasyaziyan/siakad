<?php

namespace App\Console\Commands;

use App\Models\Kurikulum;
use App\Models\RiwayatKelas;
use App\Services\KunciRapot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci rapot semester lalu yang belum dikunci (misalnya semester yang lewat
 * sebelum fitur kunci rapot ada).
 *
 * Tanpa opsi hanya membaca dan menampilkan laporan (aman di produksi).
 * Dengan --jalankan, rapot dikunci: label riwayat dibekukan, nama mapel,
 * NIP guru dan kriteria mapel disalin ke detnilai, dan kriteria bawaan sekolah
 * sekarang disalin ke rapot.
 * Nilai, catatan dan data lain tidak diubah. Semester yang sedang dipakai
 * kelas dan rapot yang sengaja dibuka admin tidak ikut dikunci.
 */
class KunciRapotCommand extends Command
{
    protected $signature = 'siakad:kunci-rapot
        {--jalankan : Kunci rapotnya (tanpa opsi ini hanya laporan)}';

    protected $description = 'Cek dan kunci rapot semester lalu yang belum dikunci';

    public function handle(KunciRapot $kunci): int
    {
        if (! Schema::hasColumn('riwayat_kelas', 'dibuka_at')) {
            $this->error('Kolom kunci rapot belum ada. Jalankan php artisan migrate dulu.');

            return self::FAILURE;
        }

        $aktif = $kunci->semesterAktif();
        $belum = RiwayatKelas::whereNotIn('id_kuri', $aktif)
            ->whereNull('dikunci_at')
            ->whereNull('dibuka_at')
            ->orderBy('id_kuri')->orderBy('id')
            ->get();
        $dibuka = RiwayatKelas::whereNotIn('id_kuri', $aktif)->whereNull('dikunci_at')->whereNotNull('dibuka_at')->count();
        $sudah = RiwayatKelas::whereNotNull('dikunci_at')->count();

        $nama = Kurikulum::get()->mapWithKeys(fn ($k) => [$k->id_kuri => $k->tahun_ajaran.' '.$k->semester]);
        $this->table(['Semester lalu', 'Rapot yang akan dikunci'], $belum->groupBy('id_kuri')
            ->map(fn ($baris, $idKuri) => [$nama[$idKuri] ?? $idKuri, $baris->count()])->values()->all());

        $this->table(['', 'Jumlah'], [
            ['Rapot yang akan dikunci', $belum->count()],
            ['Sudah dikunci, dilewati', $sudah],
            ['Dibuka admin untuk koreksi, dilewati', $dibuka],
            ['Semester berjalan, tidak dikunci', $aktif->map(fn ($id) => $nama[$id] ?? $id)->implode(', ') ?: '-'],
        ]);
        $this->line('Kriteria yang disalin adalah kriteria sekolah sekarang, jadi untuk semester lama ini perkiraan.');

        if (! $this->option('jalankan')) {
            $this->info('Ini hanya laporan, belum ada yang ditulis. Jalankan dengan --jalankan untuk mengunci.');

            return self::SUCCESS;
        }

        $dikunci = 0;
        foreach ($belum as $riwayat) {
            $dikunci += $kunci->kunci($riwayat, 'siakad:kunci-rapot', 'Kunci rapot semester lalu') ? 1 : 0;
        }
        $this->info("$dikunci rapot dikunci.");

        return self::SUCCESS;
    }
}
