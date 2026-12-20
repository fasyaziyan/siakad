<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Presensi harian satu siswa di satu hari: hadir, sakit, izin atau alpa,
 * dengan keterangan. id_kelas dan id_kuri adalah kelas dan semester siswa
 * saat presensi diisi. Lihat App\Services\PresensiHarian.
 */
class Presensi extends Model
{
    use MilikSekolah;

    protected $table = 'presensi';

    protected $fillable = ['id_siswa', 'id_kelas', 'id_kuri', 'tanggal', 'status', 'keterangan', 'oleh'];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public const HADIR = 'H';
    public const SAKIT = 'S';
    public const IZIN = 'I';
    public const ALPA = 'A';

    public const STATUS = [
        self::HADIR => 'Hadir',
        self::SAKIT => 'Sakit',
        self::IZIN => 'Izin',
        self::ALPA => 'Alpa',
    ];

    /** Kolom rapot untuk status tidak hadir. */
    public const KOLOM_RAPOT = [
        self::SAKIT => 'sakit',
        self::IZIN => 'izin',
        self::ALPA => 'alpa',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function namaStatus(): string
    {
        return self::STATUS[$this->status] ?? (string) $this->status;
    }
}
