<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * Catatan tindakan pengelola. Tidak memakai MilikSekolah: dibaca di area
 * pengelola untuk semua sekolah, dan sekolah_id boleh kosong.
 */
class LogPengelola extends Model
{
    use Prunable;

    protected $table = 'log_pengelola';

    public const BUAT_SEKOLAH = 'buat_sekolah';
    public const UBAH_SEKOLAH = 'ubah_sekolah';
    public const AKTIFKAN = 'aktifkan_sekolah';
    public const HENTIKAN = 'hentikan_sekolah';
    public const PASSWORD_ADMIN = 'password_admin';
    public const MASUK_ADMIN = 'masuk_admin';
    public const LOGIN = 'login';
    public const EKSPOR_DATA = 'ekspor_data';
    public const HAPUS_DATA = 'hapus_data';
    public const UBAH_LANGGANAN = 'ubah_langganan';
    public const BUAT_TAGIHAN = 'buat_tagihan';
    public const TAGIHAN_LUNAS = 'tagihan_lunas';
    public const TAGIHAN_BATAL = 'tagihan_batal';
    public const DUA_LANGKAH = 'dua_langkah';

    public const AKSI = [
        self::BUAT_SEKOLAH => 'Membuat sekolah',
        self::UBAH_SEKOLAH => 'Mengubah sekolah',
        self::AKTIFKAN => 'Mengaktifkan sekolah',
        self::HENTIKAN => 'Menghentikan sekolah',
        self::PASSWORD_ADMIN => 'Membuat password admin baru',
        self::MASUK_ADMIN => 'Masuk sebagai admin sekolah',
        self::LOGIN => 'Login pengelola',
        self::EKSPOR_DATA => 'Mengekspor data sekolah',
        self::HAPUS_DATA => 'Menghapus semua data sekolah',
        self::UBAH_LANGGANAN => 'Mengubah langganan',
        self::BUAT_TAGIHAN => 'Membuat tagihan',
        self::TAGIHAN_LUNAS => 'Menandai tagihan lunas',
        self::TAGIHAN_BATAL => 'Membatalkan tagihan',
        self::DUA_LANGKAH => 'Mengaktifkan verifikasi dua langkah',
    ];

    /** Tindakan yang membuka data sekolah, terlihat oleh admin sekolah itu. */
    public const TERLIHAT_SEKOLAH = [self::MASUK_ADMIN, self::EKSPOR_DATA, self::PASSWORD_ADMIN];

    /** Tautan masuk sebagai admin berlaku sebentar dan hanya sekali. */
    public const MENIT_TOKEN = 5;

    protected $fillable = [
        'pengelola_id', 'sekolah_id', 'aksi', 'user_id', 'alasan', 'keterangan',
        'token_hash', 'token_berlaku_sampai', 'mulai_at', 'selesai_at', 'ip',
    ];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'token_berlaku_sampai' => 'datetime',
        'mulai_at' => 'datetime',
        'selesai_at' => 'datetime',
    ];

    /** Lama catatan disimpan (hari), paling sedikit setahun. */
    public static function hari(): int
    {
        return max(365, (int) config('siakad.log_pengelola_hari', 730));
    }

    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(static::hari()));
    }

    public function pengelola()
    {
        return $this->belongsTo(Pengelola::class);
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    /** Admin sekolah yang dipakai, dicari tanpa saringan sekolah aktif. */
    public function admin()
    {
        return $this->belongsTo(User::class, 'user_id')->withoutGlobalScopes();
    }

    /**
     * Akses penyedia ke data satu sekolah, untuk admin sekolah itu. Tautan
     * masuk yang tidak pernah dipakai tidak ikut, karena datanya tidak dibuka.
     */
    public function scopeAksesSekolah($query, int $sekolahId)
    {
        return $query->where('sekolah_id', $sekolahId)
            ->whereIn('aksi', self::TERLIHAT_SEKOLAH)
            ->where(fn ($q) => $q->where('aksi', '!=', self::MASUK_ADMIN)->orWhereNotNull('mulai_at'));
    }

    public function namaAksi(): string
    {
        return self::AKSI[$this->aksi] ?? $this->aksi;
    }

    public static function catat(string $aksi, ?Sekolah $sekolah = null, array $data = []): self
    {
        return self::create($data + [
            'aksi' => $aksi,
            'pengelola_id' => auth('pengelola')->id(),
            'sekolah_id' => $sekolah?->getKey(),
            'ip' => request()->ip(),
        ]);
    }
}
