<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/** Satu HP atau browser orang tua yang menyalakan notifikasi (web push). */
class PushOrtu extends Model
{
    use MilikSekolah;

    protected $table = 'push_ortu';

    protected $fillable = ['sekolah_id', 'id_orang_tua', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'perangkat', 'terakhir_dipakai_at'];

    protected $hidden = ['endpoint', 'p256dh', 'auth'];

    protected $casts = [
        'terakhir_dipakai_at' => 'datetime',
    ];

    public function orangTua()
    {
        return $this->belongsTo(OrangTua::class, 'id_orang_tua');
    }

    public static function hash(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
