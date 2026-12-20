<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kurikulum extends Model
{
    protected $table = 'kurikulum';

    protected $primaryKey = 'id_kuri';

    protected $fillable = ['tahun_ajaran', 'semester'];
    public $incrementing = false;
    protected $keyType = 'string';
    public function rapot(){
        return $this -> hasMany(Rapot::class, 'id_kuri', 'id_kuri');
    }
    public function kelas(){
        return $this -> hasMany(Kelas::class, 'id_kuri', 'id_kuri');
    }
    public function nilai(){
        return $this -> hasMany(Nilai::class, 'id_kuri', 'id_kuri');
    }
}
