<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu setoran atau penarikan tabungan siswa, dengan nomor bukti. Tidak
 * pernah dihapus; yang salah dicatat dibatalkan dengan alasan. Lihat
 * App\Services\TabunganSiswa.
 */
class TabunganSiswa extends Model
{
    use MilikSekolah;

    protected $table = 'tabungan_siswa';

    public const SETOR = 'setor';
    public const TARIK = 'tarik';

    public const JENIS = [
        self::SETOR => 'Setor',
        self::TARIK => 'Tarik',
    ];

    protected $fillable = ['nomor', 'id_siswa', 'tanggal', 'jenis', 'jumlah', 'catatan', 'oleh'];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'integer',
        'dibatalkan_pada' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function scopeBerlaku($query)
    {
        return $query->whereNull($query->qualifyColumn('dibatalkan_pada'));
    }

    public function batal(): bool
    {
        return $this->dibatalkan_pada !== null;
    }

    public function setor(): bool
    {
        return $this->jenis === self::SETOR;
    }

    public function namaJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function rupiah(): string
    {
        return Rupiah::format($this->jumlah);
    }
}
