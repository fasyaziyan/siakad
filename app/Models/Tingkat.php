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

    /** Urutan tingkat: I sampai XII (atau 1 sampai 12), lalu nama lain. Dulu IX tampil sebelum VII. */
    public function urutan(): int
    {
        $nama = mb_strtoupper(trim((string) $this->nama_tingkat));
        $romawi = array_search($nama, ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'], true);

        return $romawi !== false ? $romawi + 1 : (ctype_digit($nama) ? (int) $nama : 99);
    }
}
