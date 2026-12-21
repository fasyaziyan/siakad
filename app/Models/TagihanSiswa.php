<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Support\Rupiah;
use App\Support\WaktuSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu tagihan untuk satu siswa, misalnya "SPP Januari 2027". Yang harus
 * dibayar adalah nominal dikurangi potongan (beasiswa, keringanan). Kolom
 * dibayar adalah jumlah pembayaran yang tidak dibatalkan; tagihan bisa
 * dicicil. Tagihan yang salah terbit dibatalkan, tidak dihapus.
 */
class TagihanSiswa extends Model
{
    use MilikSekolah;

    protected $table = 'tagihan_siswa';

    public const BELUM = 'belum';
    public const SEBAGIAN = 'sebagian';
    public const LUNAS = 'lunas';
    public const BATAL = 'batal';

    public const STATUS = [
        self::BELUM => 'Belum dibayar',
        self::SEBAGIAN => 'Dicicil',
        self::LUNAS => 'Lunas',
        self::BATAL => 'Dibatalkan',
    ];

    protected $fillable = [
        'id_siswa', 'jenis_tagihan_id', 'id_kelas', 'nama', 'bulan', 'nominal', 'potongan',
        'keterangan_potongan', 'jatuh_tempo', 'oleh',
    ];

    protected $casts = [
        'bulan' => 'date',
        'jatuh_tempo' => 'date',
        'dibatalkan_pada' => 'datetime',
        'nominal' => 'integer',
        'potongan' => 'integer',
        'dibayar' => 'integer',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function jenis()
    {
        return $this->belongsTo(JenisTagihan::class, 'jenis_tagihan_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function rincian()
    {
        return $this->hasMany(RincianPembayaran::class, 'tagihan_siswa_id');
    }

    public function scopeBerlaku($query)
    {
        return $query->whereNull($query->qualifyColumn('dibatalkan_pada'));
    }

    /** Tagihan yang masih ada sisanya. */
    public function scopeTerbuka($query)
    {
        return $query->berlaku()->whereRaw('nominal - potongan > dibayar');
    }

    /** Urut bulan lalu nama, tagihan sekali di akhir bulannya. */
    public function scopeUrut($query)
    {
        return $query->orderByRaw('COALESCE(bulan, DATE(created_at))')->orderBy('id');
    }

    public function batal(): bool
    {
        return $this->dibatalkan_pada !== null;
    }

    /** Yang harus dibayar setelah potongan. */
    public function harusDibayar(): int
    {
        return max(0, $this->nominal - $this->potongan);
    }

    public function sisa(): int
    {
        return $this->batal() ? 0 : max(0, $this->harusDibayar() - $this->dibayar);
    }

    public function status(): string
    {
        return match (true) {
            $this->batal() => self::BATAL,
            $this->sisa() === 0 => self::LUNAS,
            $this->dibayar > 0 => self::SEBAGIAN,
            default => self::BELUM,
        };
    }

    public function namaStatus(): string
    {
        return self::STATUS[$this->status()];
    }

    public function lewatJatuhTempo(): bool
    {
        return $this->sisa() > 0 && $this->jatuh_tempo !== null && $this->jatuh_tempo->lt(WaktuSekolah::hariIni());
    }

    public static function rupiah(int $nominal): string
    {
        return Rupiah::format($nominal);
    }
}
