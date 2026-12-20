<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $primaryKey = 'id_kelas';
    protected $fillable = ['nama_kelas', 'nip', 'id_tingkat', 'id_kuri'];

    public $incrementing = false;
    protected $keyType = 'string';
    public function siswa(){
        return $this -> hasMany(Siswa::class, 'id_kelas', 'id_kelas');
    }
    public function mapel(){
        return $this -> hasMany(Mapel::class, 'id_kelas', 'id_kelas');
    }
    public function rapot(){
        return $this -> hasMany(Rapot::class, 'id_kelas', 'id_kelas');
    }
    public function guru(){
        return $this -> belongsTo(Guru::class, 'nip' );
    }
    public function tingkat(){
        return $this -> belongsTo(Tingkat::class, 'id_tingkat' );
    }
    public function kurikulum(){
        return $this -> belongsTo(Kurikulum::class, 'id_kuri' );
    }

}