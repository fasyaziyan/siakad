<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;

use Illuminate\Database\Eloquent\Model;

class Tingkat extends Model
{
    use MilikSekolah;

    protected $table = 'tingkat';
    protected $primaryKey = 'id_tingkat';
    protected $fillable = ['nama_tingkat'];
    public $incrementing = false;
    protected $keyType = 'string';
}
