<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use MilikSekolah;

    protected $table = 'jadwal';
    protected $fillable = ['judul', 'keterangan', 'tanggal_mulai', 'tanggal_selesai', 'status'];
    protected $primaryKey = 'id';
    public $incrementing = false;
}
