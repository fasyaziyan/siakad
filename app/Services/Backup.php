<?php

namespace App\Services;

use App\Support\WaktuSekolah;

use App\Models\Sekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Backup harian: satu folder per hari di storage/app/backup (atau
 * SIAKAD_BACKUP_FOLDER) berisi salinan seluruh database dan satu ZIP data
 * per sekolah aktif (format ekspor data sekolah, dengan NIK tetap
 * terenkripsi seperti di database). Folder yang lebih tua dari
 * SIAKAD_BACKUP_HARI hari dihapus.
 *
 * Kalau penyimpanan luar diatur (SIAKAD_BACKUP_S3_BUCKET), folder hari ini
 * juga dienkripsi dan disalin ke sana lewat BackupLuar, supaya backup tetap
 * ada kalau servernya rusak. Lihat docs/operasional.md.
 */
class Backup
{
    public function __construct(
        private readonly BackupDatabase $database,
        private readonly EksporDataSekolah $ekspor,
        private readonly BackupLuar $luar,
    ) {
    }

    public static function folder(): string
    {
        return rtrim(config('siakad.backup.folder') ?: storage_path('app/backup'), '/');
    }

    public static function hari(): int
    {
        return max(1, (int) config('siakad.backup.hari', 14));
    }

    /**
     * @return array{folder: string, file: list<string>, gagal: list<string>}
     */
    public function jalankan(bool $database = true, bool $sekolah = true, bool $luar = true): array
    {
        $folder = self::folder().'/'.WaktuSekolah::hariIni()->format('Y-m-d');
        File::ensureDirectoryExists($folder, 0700);

        $file = [];
        $gagal = [];

        if ($database) {
            try {
                $file[] = $this->database->buat($folder);
            } catch (Throwable $e) {
                report($e);
                $gagal[] = 'database: '.$e->getMessage();
            }
        }

        if ($sekolah) {
            foreach (Sekolah::where('aktif', true)->orderBy('id')->get() as $s) {
                try {
                    // NIK tetap terenkripsi: file ini disimpan berhari-hari di server.
                    $file[] = $this->ekspor->buat($s, $folder.'/sekolah-'.$s->slug.'.zip', dekripsi: false);
                } catch (Throwable $e) {
                    report($e);
                    $gagal[] = $s->slug.': '.$e->getMessage();
                }
            }
        }

        if ($luar && BackupLuar::aktif() && $file !== []) {
            try {
                $this->luar->unggah($folder);
            } catch (Throwable $e) {
                report($e);
                $gagal[] = 'salinan luar: '.$e->getMessage();
            }
        }

        $this->bersihkan();

        return ['folder' => $folder, 'file' => $file, 'gagal' => $gagal];
    }

    /** Hapus folder backup harian yang sudah lewat masa simpannya. */
    public function bersihkan(): int
    {
        $batas = WaktuSekolah::hariIni()->subDays(self::hari());
        $dihapus = 0;

        foreach (File::directories(self::folder()) as $dir) {
            $nama = basename($dir);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $nama) && Carbon::createFromFormat('Y-m-d', $nama)->startOfDay()->lt($batas)) {
                File::deleteDirectory($dir);
                $dihapus++;
            }
        }

        return $dihapus;
    }

    /**
     * Backup terakhir untuk halaman pengelola.
     *
     * @return array{tanggal: Carbon, ukuran: int, file: int}|null
     */
    public static function terakhir(): ?array
    {
        if (! is_dir(self::folder())) {
            return null;
        }

        $folder = collect(File::directories(self::folder()))
            ->filter(fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', basename($d)) && File::files($d) !== [])
            ->sort()->last();
        if ($folder === null) {
            return null;
        }

        $files = File::files($folder);

        return [
            'tanggal' => Carbon::createFromTimestamp(max(array_map(fn ($f) => $f->getMTime(), $files))),
            'ukuran' => array_sum(array_map(fn ($f) => $f->getSize(), $files)),
            'file' => count($files),
        ];
    }
}
