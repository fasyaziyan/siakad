<?php

namespace App\Models;

use App\Http\Controllers\MasukPengelolaController;
use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Facades\Auth;

/**
 * Catatan akses data pribadi siswa (UU PDP): siapa melihat, mengubah,
 * mencetak atau mengunduh data siswa, dan kapan. Isi data tidak disimpan,
 * hanya nama kolom yang berubah.
 *
 * Dicatat oleh middleware `catat:aksi,parameter` di route yang membuka data
 * siswa, dan oleh SiswaObserver saat data siswa dibuat, diubah atau dihapus.
 * Siswa yang membuka datanya sendiri tidak dicatat.
 */
class LogAkses extends Model
{
    use MilikSekolah, Prunable;

    protected $table = 'log_akses';

    public const UPDATED_AT = null;

    public const LIHAT_SISWA = 'lihat_siswa';
    public const TAMBAH_SISWA = 'tambah_siswa';
    public const UBAH_SISWA = 'ubah_siswa';
    public const HAPUS_SISWA = 'hapus_siswa';
    public const SALINAN_SISWA = 'unduh_salinan_siswa';
    public const LIHAT_RAPOR = 'lihat_rapor';
    public const CETAK_RAPOR = 'cetak_rapor';
    public const CETAK_RAPOR_KELAS = 'cetak_rapor_kelas';
    public const LEGER = 'unduh_leger';
    public const UNDUH_ERAPOR = 'unduh_erapor';
    public const UNDUH_PASSWORD = 'unduh_password';
    public const LIHAT_KEUANGAN = 'lihat_keuangan';
    public const CETAK_KUITANSI = 'cetak_kuitansi';
    public const UNDUH_PENERIMAAN = 'unduh_penerimaan';
    public const PENGINGAT_WA = 'pengingat_wa';

    public const AKSI = [
        self::LIHAT_SISWA => 'Melihat data siswa',
        self::TAMBAH_SISWA => 'Menambah siswa',
        self::UBAH_SISWA => 'Mengubah data siswa',
        self::HAPUS_SISWA => 'Menghapus siswa',
        self::SALINAN_SISWA => 'Mengunduh salinan data siswa',
        self::LIHAT_RAPOR => 'Melihat rapor',
        self::CETAK_RAPOR => 'Mencetak rapor',
        self::CETAK_RAPOR_KELAS => 'Mencetak rapor satu kelas',
        self::LEGER => 'Membuka leger kelas',
        self::UNDUH_ERAPOR => 'Mengunduh nilai untuk e-Rapor',
        self::UNDUH_PASSWORD => 'Mengunduh daftar password awal',
        self::LIHAT_KEUANGAN => 'Melihat keuangan siswa',
        self::CETAK_KUITANSI => 'Mencetak kuitansi',
        self::UNDUH_PENERIMAAN => 'Mengunduh laporan penerimaan',
        self::PENGINGAT_WA => 'Membuka pengingat tagihan di WhatsApp',
    ];

    public const PERAN = [
        'user' => 'Admin',
        'guru' => 'Guru',
        'siswa' => 'Siswa',
        'ortu' => 'Orang tua',
    ];

    protected $fillable = [
        'peran', 'pelaku_id', 'pelaku_nama', 'dibantu_pengelola', 'aksi',
        'subjek_tipe', 'subjek_id', 'keterangan', 'ip',
    ];

    protected $casts = [
        'dibantu_pengelola' => 'boolean',
        'created_at' => 'datetime',
    ];

    /** Lama log disimpan (hari). Yang lebih tua dihapus `php artisan model:prune`. */
    public static function hari(): int
    {
        return max(30, (int) config('siakad.log_akses_hari', 365));
    }

    public function prunable()
    {
        return static::withoutGlobalScopes()->where('created_at', '<', now()->subDays(static::hari()));
    }

    /**
     * Catat satu akses oleh orang yang sedang login. Tanpa pelaku (perintah
     * artisan, tamu) tidak dicatat. Siswa yang membuka datanya sendiri juga
     * tidak.
     */
    public static function catat(string $aksi, ?Model $subjek = null, ?string $keterangan = null): ?self
    {
        [$peran, $pelaku] = static::pelaku();
        if ($pelaku === null) {
            return null;
        }

        $tipe = match (true) {
            $subjek instanceof Siswa => 'siswa',
            $subjek instanceof Kelas => 'kelas',
            default => null,
        };

        if ($peran === 'siswa' && $tipe === 'siswa' && (string) $subjek->getKey() === (string) $pelaku->getAuthIdentifier()) {
            return null;
        }

        $data = [
            'peran' => $peran,
            'pelaku_id' => (string) $pelaku->getAuthIdentifier(),
            'pelaku_nama' => mb_substr((string) ($pelaku->name ?? $pelaku->nama ?? $pelaku->nama_guru ?? ''), 0, 255),
            'dibantu_pengelola' => request()->hasSession() && request()->session()->has(MasukPengelolaController::SESI),
            'aksi' => $aksi,
            'subjek_tipe' => $tipe,
            'subjek_id' => $subjek?->getKey() !== null ? (string) $subjek->getKey() : null,
            'keterangan' => $keterangan !== null ? mb_substr($keterangan, 0, 255) : null,
            'ip' => request()->ip(),
        ];

        // Tanpa sekolah aktif (jarang: misalnya tes), ambil sekolah dari subjeknya.
        $log = new static($data);
        if ($subjek !== null && $subjek->getAttribute('sekolah_id') !== null) {
            $log->sekolah_id = $subjek->getAttribute('sekolah_id');
        }
        $log->save();

        return $log;
    }

    /** @return array{0: ?string, 1: ?\Illuminate\Contracts\Auth\Authenticatable} */
    public static function pelaku(): array
    {
        // Guard yang dipakai halaman ini (EnsureRole memasangnya sebagai guard default).
        $bawaan = Auth::getDefaultDriver();
        if (isset(self::PERAN[$bawaan]) && ($user = Auth::guard($bawaan)->user())) {
            return [$bawaan, $user];
        }

        foreach (array_keys(self::PERAN) as $guard) {
            if ($user = Auth::guard($guard)->user()) {
                return [$guard, $user];
            }
        }

        return [null, null];
    }

    public function namaAksi(): string
    {
        return self::AKSI[$this->aksi] ?? $this->aksi;
    }

    public function namaPeran(): string
    {
        return self::PERAN[$this->peran] ?? $this->peran;
    }

    /** Siswa yang datanya diakses, termasuk yang sudah lulus atau keluar. */
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'subjek_id', 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'subjek_id', 'id_kelas');
    }
}
