<?php

namespace App\Console\Commands;

use App\Support\RiwayatBackfill;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Mengisi riwayat kelas siswa per semester dari nilai dan rapot yang sudah
 * ada, supaya rapot semester lalu bisa dibuka lagi.
 *
 * Tanpa opsi hanya membaca dan menampilkan laporan (aman di produksi).
 * Dengan --jalankan, riwayat yang belum ada ditulis. Data lain tidak diubah.
 */
class RiwayatCommand extends Command
{
    protected $signature = 'siakad:riwayat
        {--jalankan : Tulis riwayat yang belum ada (tanpa opsi ini hanya laporan)}
        {--csv= : Simpan rincian laporan ke file CSV ini}';

    protected $description = 'Cek dan isi riwayat kelas siswa per semester dari nilai dan rapot yang sudah ada';

    public function handle(): int
    {
        if (! Schema::hasTable('riwayat_kelas')) {
            $this->error('Tabel riwayat_kelas belum ada. Jalankan php artisan migrate dulu.');

            return self::FAILURE;
        }

        $hasil = RiwayatBackfill::analisis();
        $perkiraan = $hasil->rencana->where('sumber', 'migrasi_perkiraan')->count();

        $this->table(['', 'Jumlah'], [
            ['Riwayat yang akan dibuat', $hasil->rencana->count()],
            ['  semester berjalan', $hasil->rencana->count() - $perkiraan],
            ['  semester lalu (label perkiraan dari data sekarang)', $perkiraan],
            ['Sudah ada, dilewati', $hasil->sudahAda],
            ['Konflik, tidak diisi (lihat rincian)', $hasil->konflik->count()],
            ['Pindah kelas di tengah semester (dicatat di kelas sekarang)', $hasil->pindahTengahSemester->count()],
            ['Baris rapot kosong di kelas lain (tidak dipakai)', $hasil->barisRapotKosong->count()],
            ['Nilai yang mapelnya sudah dihapus', $hasil->nilaiTanpaMapel],
            ['Siswa yang kelasnya tanpa kurikulum', $hasil->siswaTanpaSemester->count()],
            ['Kelas pernah diedit', $hasil->pernahDiedit['kelas']],
            ['Mapel pernah diedit', $hasil->pernahDiedit['mapel']],
            ['Kurikulum pernah diedit', $hasil->pernahDiedit['kurikulum']],
        ]);

        if ($hasil->konflik->isNotEmpty()) {
            $this->warn('Konflik: siswa punya data di lebih dari satu kelas pada semester yang sama. Riwayatnya tidak diisi otomatis.');
            $this->table(['NISN', 'Kurikulum', 'Kelas', 'Alasan'], $hasil->konflik->take(20)->map(fn ($k) => array_values($k))->all());
            if ($hasil->konflik->count() > 20) {
                $this->line('... dan '.($hasil->konflik->count() - 20).' lainnya (pakai --csv untuk rincian lengkap).');
            }
        }

        if (array_sum($hasil->pernahDiedit) > 0) {
            $this->line('Kelas, mapel atau kurikulum yang pernah diedit bisa membuat label semester lalu berbeda dari aslinya.');
        }

        if ($csv = $this->option('csv')) {
            $this->tulisCsv($csv, $hasil);
            $this->info("Rincian disimpan di $csv");
        }

        if (! $this->option('jalankan')) {
            $this->info('Ini hanya laporan, belum ada yang ditulis. Jalankan dengan --jalankan untuk mengisi riwayat.');

            return self::SUCCESS;
        }

        $ditulis = $hasil->jalankan();
        $this->info("$ditulis riwayat ditulis.");

        return self::SUCCESS;
    }

    private function tulisCsv(string $path, RiwayatBackfill $hasil): void
    {
        $file = fopen($path, 'w');
        fputcsv($file, ['jenis', 'id_siswa', 'id_kuri', 'id_kelas', 'keterangan'], escape: '');

        foreach ($hasil->rencana as $r) {
            fputcsv($file, ['akan_dibuat', $r['id_siswa'], $r['id_kuri'], $r['id_kelas'], $r['sumber']], escape: '');
        }
        foreach ($hasil->konflik as $r) {
            fputcsv($file, ['konflik', $r['id_siswa'], $r['id_kuri'], $r['kelas'], $r['alasan']], escape: '');
        }
        foreach ($hasil->pindahTengahSemester as $r) {
            fputcsv($file, ['pindah_tengah_semester', $r['id_siswa'], $r['id_kuri'], $r['id_kelas'], 'nilai di kelas ini tidak tampil di rapot'], escape: '');
        }
        foreach ($hasil->barisRapotKosong as $r) {
            fputcsv($file, ['rapot_kosong', $r['id_siswa'], $r['id_kuri'], $r['id_kelas'], ''], escape: '');
        }
        foreach ($hasil->siswaTanpaSemester as $r) {
            fputcsv($file, ['kelas_tanpa_kurikulum', $r['id_siswa'], '', $r['id_kelas'], $r['nama']], escape: '');
        }

        fclose($file);
    }
}
