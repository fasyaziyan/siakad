<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu sekolah klien siakad. Semua data sekolah (guru, siswa, kelas, nilai,
 * rapot, admin, dst.) menyimpan sekolah_id dan hanya terlihat di sekolahnya
 * sendiri (lihat App\Models\Concerns\MilikSekolah).
 *
 * Sekolah dibuka dari subdomain {slug}.{SIAKAD_DOMAIN}, dari domain sendiri
 * (kolom domain), atau sebagai sekolah bawaan (lihat config/siakad.php).
 */
class Sekolah extends Model
{
    protected $table = 'sekolah';

    protected $fillable = [
        'slug', 'domain', 'nama', 'npsn', 'jenjang', 'naungan', 'instansi_induk', 'yayasan',
        'alamat', 'telepon', 'email', 'kepala_sekolah', 'nip_kepala_sekolah', 'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'pengaturan' => 'array',
    ];

    public const JENJANG = [
        'sd' => 'SD/MI',
        'smp' => 'SMP/MTs',
        'sma' => 'SMA/MA',
        'smk' => 'SMK/MAK',
    ];

    public const NAUNGAN = [
        'kemendikdasmen' => 'Kemendikdasmen',
        'kemenag' => 'Kemenag (madrasah)',
    ];

    public function madrasah(): bool
    {
        return $this->naungan === 'kemenag';
    }

    /** Jabatan penanda tangan rapor: Kepala Madrasah untuk madrasah. */
    public function jabatanKepala(): string
    {
        return $this->madrasah() ? 'Kepala Madrasah' : 'Kepala Sekolah';
    }

    public function namaJenjang(): string
    {
        return self::JENJANG[$this->jenjang] ?? (string) $this->jenjang;
    }

    public function namaNaungan(): string
    {
        return self::NAUNGAN[$this->naungan] ?? (string) $this->naungan;
    }
}
