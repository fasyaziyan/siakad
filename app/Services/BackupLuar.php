<?php

namespace App\Services;

use App\Support\WaktuSekolah;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Salinan backup harian ke penyimpanan S3 di luar server (AWS S3,
 * Cloudflare R2, Backblaze B2, atau penyedia lain yang S3-compatible).
 *
 * Setiap file dienkripsi dengan SandiBackup sebelum diunggah ke
 * {tanggal}/{nama}.enc, jadi penyedia penyimpanan tidak bisa membaca isinya.
 * Folder tanggal yang lebih tua dari SIAKAD_BACKUP_LUAR_HARI hari dihapus
 * dari penyimpanan. Hasil terakhir dicatat di salinan-luar.json di folder
 * backup untuk halaman pengelola. Lihat docs/operasional.md.
 */
class BackupLuar
{
    public const DISK = 'backup_luar';

    public function __construct(private readonly SandiBackup $sandi)
    {
    }

    /** Penyimpanan luar diatur kalau bucket-nya diisi. */
    public static function aktif(): bool
    {
        return filled(config('filesystems.disks.'.self::DISK.'.bucket'));
    }

    public static function hari(): int
    {
        return max(1, (int) config('siakad.backup.luar_hari', 30));
    }

    /**
     * Enkripsi dan unggah semua file di satu folder backup harian.
     *
     * @return list<string> path di penyimpanan luar
     */
    public function unggah(string $folder): array
    {
        try {
            $kunci = SandiBackup::kunci();
            $tanggal = basename($folder);
            $disk = Storage::disk(self::DISK);
            $hasil = [];

            foreach (File::files($folder) as $file) {
                $sementara = tempnam(sys_get_temp_dir(), 'siakad-enc');
                try {
                    $this->sandi->enkripsi($file->getPathname(), $sementara, $kunci);
                    $tujuan = $tanggal.'/'.$file->getFilename().'.enc';

                    $aliran = fopen($sementara, 'rb');
                    try {
                        $disk->writeStream($tujuan, $aliran);
                    } finally {
                        if (is_resource($aliran)) {
                            fclose($aliran);
                        }
                    }

                    if ($disk->size($tujuan) !== filesize($sementara)) {
                        throw new RuntimeException("Ukuran {$tujuan} di penyimpanan luar tidak sama dengan file aslinya.");
                    }
                    $hasil[] = $tujuan;
                } finally {
                    @unlink($sementara);
                }
            }

            $this->bersihkan();
            $this->catat(true, count($hasil), null);

            return $hasil;
        } catch (Throwable $e) {
            $this->catat(false, 0, $e->getMessage());
            throw $e;
        }
    }

    /** Hapus folder tanggal di penyimpanan luar yang sudah lewat masa simpannya. */
    public function bersihkan(): int
    {
        $disk = Storage::disk(self::DISK);
        $batas = WaktuSekolah::hariIni()->subDays(self::hari());
        $dihapus = 0;

        foreach ($disk->directories() as $dir) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dir) && Carbon::createFromFormat('Y-m-d', $dir)->startOfDay()->lt($batas)) {
                $disk->deleteDirectory($dir);
                $dihapus++;
            }
        }

        return $dihapus;
    }

    /** Tulis, baca lagi dan hapus satu file kecil untuk menguji pengaturan. */
    public function uji(): void
    {
        $disk = Storage::disk(self::DISK);
        $path = 'uji-siakad-'.now()->format('YmdHis').'.txt';
        $isi = 'Uji koneksi siakad '.now()->toIso8601String();

        $disk->put($path, $isi);
        try {
            if ($disk->get($path) !== $isi) {
                throw new RuntimeException('File uji terbaca berbeda dari yang ditulis.');
            }
        } finally {
            $disk->delete($path);
        }
    }

    /**
     * Hasil salinan terakhir untuk halaman pengelola.
     *
     * @return array{tanggal: Carbon, berhasil: bool, file: int, pesan: ?string}|null
     */
    public static function terakhir(): ?array
    {
        $path = self::fileStatus();
        if (! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || ! isset($data['waktu'])) {
            return null;
        }

        return [
            'tanggal' => Carbon::parse($data['waktu']),
            'berhasil' => (bool) ($data['berhasil'] ?? false),
            'file' => (int) ($data['file'] ?? 0),
            'pesan' => $data['pesan'] ?? null,
        ];
    }

    private static function fileStatus(): string
    {
        return Backup::folder().'/salinan-luar.json';
    }

    private function catat(bool $berhasil, int $file, ?string $pesan): void
    {
        File::ensureDirectoryExists(Backup::folder(), 0700);
        File::put(self::fileStatus(), json_encode([
            'waktu' => now()->toIso8601String(),
            'berhasil' => $berhasil,
            'file' => $file,
            'pesan' => $pesan === null ? null : mb_substr($pesan, 0, 500),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
