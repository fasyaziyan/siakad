<?php

namespace App\Models;

use App\Support\SekolahAktif;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Error aplikasi yang dilaporkan Laravel (selain 404, 403, validasi dan
 * sejenisnya), untuk menu Error di halaman pengelola. Tidak memakai
 * MilikSekolah: dibaca pengelola untuk semua sekolah, sekolah_id boleh
 * kosong (perintah artisan, halaman pengelola).
 *
 * Error yang sama di hari yang sama digabung (kolom sidik). Untuk
 * QueryException hanya SQL tanpa nilai yang disimpan.
 */
class LogError extends Model
{
    use Prunable;

    protected $table = 'log_error';

    public $timestamps = false;

    /** Log error disimpan 90 hari. */
    public const HARI = 90;

    protected $fillable = ['sekolah_id', 'sidik', 'kelas', 'pesan', 'lokasi', 'alamat', 'peran', 'jumlah', 'pertama_at', 'terakhir_at', 'selesai_at'];

    protected $casts = [
        'pertama_at' => 'datetime',
        'terakhir_at' => 'datetime',
        'selesai_at' => 'datetime',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function prunable()
    {
        return static::where('terakhir_at', '<', now()->subDays(self::HARI));
    }

    /**
     * Catat satu error. Tidak pernah melempar error lagi: kalau database
     * juga bermasalah, error tetap tercatat di storage/logs seperti biasa.
     */
    public static function catat(Throwable $e): void
    {
        try {
            $kelas = get_class($e);
            $pesan = $e instanceof QueryException
                ? 'SQLSTATE '.$e->getCode().' pada: '.$e->getSql()
                : $e->getMessage();
            $pesan = mb_substr($pesan, 0, 2000);
            $lokasi = mb_substr(str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()).':'.$e->getLine(), 0, 255);
            $sekolahId = SekolahAktif::id();
            $sidik = hash('sha256', implode('|', [now()->toDateString(), $sekolahId, $kelas, $lokasi, $pesan]));

            $alamat = null;
            $peran = null;
            if (request()->route() !== null || ! app()->runningInConsole()) {
                $alamat = mb_substr(request()->method().' '.request()->path(), 0, 255);
                foreach (['pengelola', 'user', 'guru', 'siswa', 'ortu'] as $guard) {
                    if (Auth::guard($guard)->check()) {
                        $peran = $guard;
                        break;
                    }
                }
            } else {
                $alamat = mb_substr('artisan '.implode(' ', array_slice($_SERVER['argv'] ?? [], 1, 3)), 0, 255);
            }

            $sekarang = now();
            $ada = DB::table('log_error')->where('sidik', $sidik)->increment('jumlah', 1, ['terakhir_at' => $sekarang, 'selesai_at' => null]);
            if ($ada === 0) {
                DB::table('log_error')->insert([
                    'sekolah_id' => $sekolahId, 'sidik' => $sidik, 'kelas' => mb_substr($kelas, 0, 255), 'pesan' => $pesan,
                    'lokasi' => $lokasi, 'alamat' => $alamat, 'peran' => $peran, 'jumlah' => 1,
                    'pertama_at' => $sekarang, 'terakhir_at' => $sekarang,
                ]);
            }
        } catch (Throwable) {
            // Database tidak bisa dipakai: cukup log file Laravel.
        }
    }

    /** Jumlah kejadian error yang belum ditandai selesai, dalam $jam terakhir. */
    public static function baru(int $jam = 24): int
    {
        try {
            return (int) static::whereNull('selesai_at')->where('terakhir_at', '>=', now()->subHours($jam))->sum('jumlah');
        } catch (Throwable) {
            return 0;
        }
    }
}
