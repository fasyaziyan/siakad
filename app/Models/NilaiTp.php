<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/** Nilai sumatif satu siswa untuk satu tujuan pembelajaran (0-100, boleh kosong). */
class NilaiTp extends Model
{
    use MilikSekolah;

    protected $table = 'nilai_tp';

    protected $fillable = ['id_tp', 'id_siswa', 'nilai'];

    protected $casts = ['nilai' => 'integer'];

    public function tujuan()
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'id_tp');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}
