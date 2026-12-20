<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Detail_kelas extends Model
{
    use MilikSekolah;

    protected $table = 'detail_kelas';
    protected $fillable = ['id_siswa', 'id_kelas'];

    public $incrementing = false;
}
