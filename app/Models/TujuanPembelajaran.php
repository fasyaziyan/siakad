<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Tujuan pembelajaran (lingkup materi) satu mapel kelas di satu semester,
 * dibuat guru mapel. Nilai sumatif tiap siswa ada di nilai_tp. Rata-ratanya,
 * bersama sumatif akhir semester, menjadi nilai akhir di rapor, dan
 * tujuan pembelajaran tertinggi dan terendah menjadi deskripsi capaian.
 */
class TujuanPembelajaran extends Model
{
    use MilikSekolah;

    protected $table = 'tujuan_pembelajaran';

    protected $fillable = ['id_mapel', 'id_kuri', 'urutan', 'deskripsi'];

    protected $casts = ['urutan' => 'integer'];

    public function mapel()
    {
        return $this->belongsTo(Mapel::class, 'id_mapel');
    }

    public function nilai()
    {
        return $this->hasMany(NilaiTp::class, 'id_tp');
    }

    /** Tujuan pembelajaran satu mapel di satu semester, urut. */
    public function scopeUntuk($query, string $idMapel, ?string $idKuri)
    {
        return $query->where('id_mapel', $idMapel)->where('id_kuri', $idKuri)->orderBy('urutan')->orderBy('id');
    }
}
