<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Master mata pelajaran sekolah (katalog): kode singkat, nama, kelompok dan
 * urutan di rapor, dan kriteria ketercapaiannya (kosong: kriteria bawaan
 * sekolah, lihat App\Support\Penilaian). Baris mapel adalah penugasan mengajar: mata pelajaran
 * ini di satu kelas, dengan gurunya.
 */
class MataPelajaran extends Model
{
    use BisaNonaktif, MilikSekolah;

    protected $table = 'mata_pelajaran';

    protected $fillable = ['kode', 'nama', 'kelompok', 'urutan', 'kriteria', 'aktif'];

    protected $casts = ['urutan' => 'integer', 'kriteria' => 'integer'];

    public const KELOMPOK = [
        'umum' => 'Umum',
        'agama' => 'Agama',
        'mulok' => 'Muatan lokal',
        'pilihan' => 'Pilihan',
    ];

    protected static function booted(): void
    {
        // Nama di katalog berubah: nama mapel di semua kelas ikut berubah.
        // Rapot yang sudah dikunci tetap memakai nama yang disalin saat dikunci.
        static::updated(function (MataPelajaran $mataPelajaran) {
            if ($mataPelajaran->wasChanged('nama')) {
                Mapel::where('id_mata_pelajaran', $mataPelajaran->id)->update(['nama_mapel' => $mataPelajaran->nama]);
            }
        });
    }

    public function mapel()
    {
        return $this->hasMany(Mapel::class, 'id_mata_pelajaran');
    }

    public function namaKelompok(): string
    {
        return self::KELOMPOK[$this->kelompok] ?? (string) $this->kelompok;
    }

    /** Urutan katalog: kelompok tidak dipakai, cukup urutan lalu nama. */
    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('nama');
    }
}
