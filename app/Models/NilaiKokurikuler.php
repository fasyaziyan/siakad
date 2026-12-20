<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/** Capaian kokurikuler satu siswa: kode capaian per dimensi dan deskripsinya. */
class NilaiKokurikuler extends Model
{
    use MilikSekolah;

    protected $table = 'nilai_kokurikuler';

    protected $fillable = ['id_kokurikuler', 'id_siswa', 'id_kuri', 'capaian', 'deskripsi', 'snapshot_nama'];

    protected $casts = ['capaian' => 'array'];

    public function kegiatan()
    {
        return $this->belongsTo(Kokurikuler::class, 'id_kokurikuler');
    }
}
