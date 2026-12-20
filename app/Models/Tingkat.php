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

    protected static function booted(): void
    {
        // Tingkat lama memakai id TKT-xxxx; yang dibuat otomatis memakai ULID.
        static::creating(function (Tingkat $tingkat) {
            $tingkat->id_tingkat ??= (string) \Illuminate\Support\Str::ulid();
        });
    }
}
