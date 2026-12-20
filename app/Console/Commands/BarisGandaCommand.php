<?php

namespace App\Console\Commands;

use App\Support\BarisGanda;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menampilkan baris ganda di detnilai dan rapot (kunci yang sama lebih dari
 * sekali), yang menghalangi migration unique index.
 *
 * Dengan --hapus, tiap kelompok disisakan satu baris: yang terakhir diubah
 * (updated_at terbaru, lalu id terbesar). Baris yang dihapus disimpan dulu
 * sebagai JSON di storage/app/baris-ganda/, jadi masih bisa dikembalikan.
 */
class BarisGandaCommand extends Command
{
    protected $signature = 'siakad:baris-ganda
        {--hapus : Hapus baris ganda, sisakan satu baris per kelompok}
        {--force : Jangan minta konfirmasi sebelum menghapus}';

    protected $description = 'Cari baris ganda di detnilai dan rapot yang menghalangi unique index';

    /** Kolom yang tidak ikut dibandingkan saat mengecek apakah isi baris sama. */
    private const KOLOM_META = ['id', 'created_at', 'updated_at'];

    public function handle(): int
    {
        $baris = [];
        $dihapus = [];
        $isiBerbeda = 0;

        foreach (array_keys(BarisGanda::KUNCI) as $tabel) {
            $kunci = BarisGanda::kunci($tabel);
            foreach (BarisGanda::kelompok($tabel) as $kelompok) {
                $isi = BarisGanda::barisKelompok($tabel, $kelompok);
                $simpan = $isi->first();
                $buang = $isi->slice(1)->values();

                $sama = $buang->every(fn ($row) => $this->isi($row, $kunci) === $this->isi($simpan, $kunci));
                if (! $sama) {
                    $isiBerbeda++;
                }

                $baris[] = [
                    $tabel,
                    collect($kunci)->map(fn ($kolom) => $kelompok->{$kolom})->implode(' / '),
                    $simpan->id.' ('.$this->ringkas($simpan, $tabel).')',
                    $buang->map(fn ($row) => $row->id.' ('.$this->ringkas($row, $tabel).')')->implode(', '),
                    $sama ? 'ya' : 'TIDAK',
                ];

                foreach ($buang as $row) {
                    $dihapus[$tabel][] = (array) $row;
                }
            }
        }

        if ($baris === []) {
            $this->info('Tidak ada baris ganda di detnilai dan rapot. Unique index bisa dipasang dengan php artisan migrate.');

            return self::SUCCESS;
        }

        $this->table(['Tabel', 'Kunci', 'Dipertahankan', 'Akan dihapus', 'Isi sama?'], $baris);

        $jumlahHapus = collect($dihapus)->sum(fn ($rows) => count($rows));
        $this->line(count($baris)." kelompok ganda, $jumlahHapus baris akan dihapus kalau dijalankan dengan --hapus.");
        if ($isiBerbeda > 0) {
            $this->warn("$isiBerbeda kelompok isinya berbeda (kolom Isi sama? = TIDAK). Yang dipertahankan adalah baris yang terakhir diubah. Cek dulu kelompok itu sebelum menghapus.");
        }

        if (! $this->option('hapus')) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Hapus $jumlahHapus baris ganda?")) {
            $this->line('Dibatalkan, tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        $file = 'baris-ganda/'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($file, json_encode($dihapus, JSON_PRETTY_PRINT));

        DB::transaction(function () use ($dihapus) {
            foreach ($dihapus as $tabel => $rows) {
                DB::table($tabel)->whereIn('id', array_column($rows, 'id'))->delete();
            }
        });

        $this->info("$jumlahHapus baris dihapus. Salinannya tersimpan di ".Storage::disk('local')->path($file).'.');
        $this->line('Sekarang jalankan php artisan migrate untuk memasang unique index.');

        return self::SUCCESS;
    }

    /** Isi baris di luar kolom kunci dan kolom meta, untuk dibandingkan. */
    private function isi(object $row, array $kunci): array
    {
        return collect((array) $row)->except([...$kunci, ...self::KOLOM_META])->all();
    }

    private function ringkas(object $row, string $tabel): string
    {
        $isi = $tabel === 'detnilai'
            ? 'nilai '.($row->nilai ?? '-')
            : 'sakit '.($row->sakit ?? '-').', izin '.($row->izin ?? '-').', alpa '.($row->alpa ?? '-');

        return $isi.', diubah '.($row->updated_at ?? '-');
    }
}
