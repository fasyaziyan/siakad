<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu pembayaran siswa dengan satu kuitansi, untuk satu atau beberapa
 * tagihan (rincian). Tidak pernah dihapus; pembayaran yang salah dicatat
 * dibatalkan dengan alasan dan kuitansinya bertanda DIBATALKAN.
 */
class PembayaranSiswa extends Model
{
    use MilikSekolah;

    protected $table = 'pembayaran_siswa';

    public const TUNAI = 'tunai';
    public const TRANSFER = 'transfer';
    public const LAINNYA = 'lainnya';

    public const CARA = [
        self::TUNAI => 'Tunai',
        self::TRANSFER => 'Transfer bank',
        self::LAINNYA => 'Lainnya (QRIS, dompet digital)',
    ];

    protected $fillable = ['nomor', 'id_siswa', 'tanggal', 'cara', 'total', 'catatan', 'oleh'];

    protected $casts = [
        'tanggal' => 'date',
        'total' => 'integer',
        'dibatalkan_pada' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPembayaran::class, 'pembayaran_id');
    }

    public function scopeBerlaku($query)
    {
        return $query->whereNull($query->qualifyColumn('dibatalkan_pada'));
    }

    public function batal(): bool
    {
        return $this->dibatalkan_pada !== null;
    }

    public function namaCara(): string
    {
        return self::CARA[$this->cara] ?? $this->cara;
    }

    public function rupiah(): string
    {
        return Rupiah::format($this->total);
    }
}
