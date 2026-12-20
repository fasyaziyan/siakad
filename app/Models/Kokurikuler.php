<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Kegiatan kokurikuler satu semester (pengganti P5): koordinator, tema,
 * kelas peserta dan dimensi yang dinilai. Capaian tiap siswa ada di
 * nilai_kokurikuler.
 */
class Kokurikuler extends Model
{
    use MilikSekolah;

    protected $table = 'kokurikuler';

    protected $fillable = ['id_kuri', 'nama', 'tema', 'id_koordinator', 'dimensi'];

    protected $casts = ['dimensi' => 'array'];

    /** Delapan dimensi profil lulusan (Permendikdasmen 13/2025). */
    public const DIMENSI_PROFIL = [
        'keimanan' => 'Keimanan dan Ketakwaan terhadap Tuhan YME',
        'kewargaan' => 'Kewargaan',
        'penalaran' => 'Penalaran Kritis',
        'kreativitas' => 'Kreativitas',
        'kolaborasi' => 'Kolaborasi',
        'kemandirian' => 'Kemandirian',
        'kesehatan' => 'Kesehatan',
        'komunikasi' => 'Komunikasi',
    ];

    /** Panca Cinta, untuk madrasah (KMA 1503/2025). */
    public const DIMENSI_PANCA_CINTA = [
        'cinta_allah' => 'Cinta Allah dan Rasul-Nya',
        'cinta_ilmu' => 'Cinta Ilmu',
        'cinta_lingkungan' => 'Cinta Lingkungan',
        'cinta_sesama' => 'Cinta Diri dan Sesama',
        'cinta_tanah_air' => 'Cinta Tanah Air',
    ];

    /** Capaian tiap dimensi, dari yang terendah. */
    public const CAPAIAN = [
        'MB' => 'Mulai Berkembang',
        'SB' => 'Sedang Berkembang',
        'BSH' => 'Berkembang Sesuai Harapan',
        'SAB' => 'Sangat Berkembang',
    ];

    /** Dimensi yang bisa dipilih sekolah ini: Panca Cinta hanya untuk madrasah. */
    public static function pilihanDimensi(?Sekolah $sekolah): array
    {
        return self::DIMENSI_PROFIL + ($sekolah?->madrasah() ? self::DIMENSI_PANCA_CINTA : []);
    }

    public static function namaDimensi(string $kode): string
    {
        return self::DIMENSI_PROFIL[$kode] ?? self::DIMENSI_PANCA_CINTA[$kode] ?? $kode;
    }

    public function koordinator()
    {
        return $this->belongsTo(Guru::class, 'id_koordinator');
    }

    public function kurikulum()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kuri');
    }

    public function kelas()
    {
        return $this->belongsToMany(Kelas::class, 'kokurikuler_kelas', 'id_kokurikuler', 'id_kelas')->withTimestamps();
    }

    public function nilai()
    {
        return $this->hasMany(NilaiKokurikuler::class, 'id_kokurikuler');
    }

    public function dikoordinasiOleh(?Guru $guru): bool
    {
        return $guru !== null && $this->id_koordinator !== null && (string) $guru->getKey() === (string) $this->id_koordinator;
    }

    /**
     * Deskripsi otomatis dari capaian tiap dimensi: dimensi dengan capaian
     * tertinggi dan terendah. Null kalau belum ada capaian.
     *
     * @param  array<string, string|null>  $capaian  kode dimensi => kode capaian
     */
    public static function deskripsiOtomatis(array $capaian): ?string
    {
        $urutan = array_flip(array_keys(self::CAPAIAN));
        $terisi = array_filter($capaian, fn ($c) => isset($urutan[$c]));
        if ($terisi === []) {
            return null;
        }

        $tinggi = max(array_map(fn ($c) => $urutan[$c], $terisi));
        $rendah = min(array_map(fn ($c) => $urutan[$c], $terisi));
        $dimensi = fn (int $tingkat) => implode(', ', array_map(
            fn ($kode) => mb_strtolower(self::namaDimensi($kode)),
            array_keys(array_filter($terisi, fn ($c) => $urutan[$c] === $tingkat)),
        ));
        $kata = array_values(self::CAPAIAN);

        $kalimat = ['Ananda '.mb_strtolower($kata[$tinggi]).' dalam dimensi '.$dimensi($tinggi).'.'];
        if ($rendah < $tinggi) {
            $kalimat[] = 'Masih '.mb_strtolower($kata[$rendah]).' dalam dimensi '.$dimensi($rendah).'.';
        }

        return implode(' ', $kalimat);
    }
}
