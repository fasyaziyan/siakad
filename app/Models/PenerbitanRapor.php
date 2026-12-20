<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Rapor satu kelas di satu semester yang sudah diterbitkan admin: tampil ke
 * siswa, dengan tanggal rapor di atas tanda tangan.
 */
class PenerbitanRapor extends Model
{
    use MilikSekolah;

    protected $table = 'penerbitan_rapor';

    protected $fillable = ['id_kelas', 'id_kuri', 'tanggal', 'oleh'];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public static function untuk(?string $idKelas, ?string $idKuri): ?self
    {
        if ($idKelas === null || $idKuri === null) {
            return null;
        }

        return static::where('id_kelas', $idKelas)->where('id_kuri', $idKuri)->first();
    }

    /** Tanggal rapor dalam bahasa Indonesia, misalnya 20 Desember 2026. */
    public function tanggalRapor(): ?string
    {
        return $this->tanggal === null ? null : self::tanggalIndonesia($this->tanggal);
    }

    public static function tanggalIndonesia(\DateTimeInterface $tanggal): string
    {
        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return (int) $tanggal->format('j').' '.$bulan[(int) $tanggal->format('n') - 1].' '.$tanggal->format('Y');
    }
}
