<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Rapot extends Model
{
    use MilikSekolah;

    protected $primaryKey = 'id';
    protected $table = 'rapot';
    protected $fillable = ['id_siswa', 'id_kuri', 'id_kelas', 'keterangan', 'sakit', 'izin', 'alpa', 'kkm'];
    public $incrementing = false;
    public function siswa(){
        return $this -> belongsTo(Siswa::class, 'id_siswa');
    }
    public function kurikulum(){
        return $this -> belongsTo(Kurikulum::class, 'id_kuri');
    }
    public function kelas(){
        return $this -> belongsTo(Kelas::class, 'id_kelas');
    }
}

    
