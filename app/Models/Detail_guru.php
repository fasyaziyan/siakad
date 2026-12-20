<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Detail_guru extends Model
{
    use MilikSekolah;

    protected $table = 'detail_guru';
    protected $primaryKey = 'id_guru';
    protected $fillable = ['id_guru', 'id_mapel'];
    protected $guarded = [];

    public $incrementing = false;
    public function guru(){
        return $this -> morphTo(__FUNCTION__,'guru_id','guru_type');
    }
}
