<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Models\Scopes\SekolahScope;
use Illuminate\Database\Eloquent\Model;

class KKM extends Model
{
    use MilikSekolah;

    protected $table = 'kkm';
    protected $fillable = ['set_kkm'];
    protected $primaryKey = 'id';
    public $incrementing = false;

    /**
     * KKM satu sekolah (satu baris per sekolah). Tanpa $sekolahId: sekolah
     * yang sedang dibuka. Null kalau sekolah itu belum mengatur KKM.
     */
    public static function nilai(?int $sekolahId = null): ?int
    {
        $query = $sekolahId === null
            ? static::query()
            : static::withoutGlobalScope(SekolahScope::class)->where('sekolah_id', $sekolahId);
        $nilai = $query->orderBy('id')->value('set_kkm');

        return $nilai === null ? null : (int) $nilai;
    }
}
