<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/** Satu siswa di satu kegiatan ekstrakurikuler di satu semester, dengan nilainya. */
class AnggotaEkskul extends Model
{
    use MilikSekolah;

    protected $table = 'anggota_ekskul';

    protected $fillable = ['id_ekskul', 'id_siswa', 'id_kuri', 'predikat', 'keterangan', 'snapshot_nama'];

    public function ekstrakurikuler()
    {
        return $this->belongsTo(Ekstrakurikuler::class, 'id_ekskul');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }

    public function namaPredikat(): ?string
    {
        return Ekstrakurikuler::PREDIKAT[$this->predikat] ?? null;
    }
}
