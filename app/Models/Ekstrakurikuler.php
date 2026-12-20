<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Kegiatan ekstrakurikuler sekolah dengan pembinanya. Anggota tiap semester
 * beserta predikat dan keterangannya ada di anggota_ekskul.
 */
class Ekstrakurikuler extends Model
{
    use BisaNonaktif, MilikSekolah;

    protected $table = 'ekstrakurikuler';

    protected $fillable = ['nama', 'id_pembina', 'wajib', 'aktif'];

    protected $casts = ['wajib' => 'boolean'];

    /** Predikat ekstrakurikuler di rapor. */
    public const PREDIKAT = ['SB' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Cukup', 'K' => 'Kurang'];

    public function pembina()
    {
        return $this->belongsTo(Guru::class, 'id_pembina');
    }

    public function anggota()
    {
        return $this->hasMany(AnggotaEkskul::class, 'id_ekskul');
    }

    /** Guru ini pembina kegiatan ini. */
    public function dibinaOleh(?Guru $guru): bool
    {
        return $guru !== null && $this->id_pembina !== null && (string) $guru->getKey() === (string) $this->id_pembina;
    }
}
