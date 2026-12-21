<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/** Bagian satu pembayaran untuk satu tagihan. */
class RincianPembayaran extends Model
{
    use MilikSekolah;

    protected $table = 'pembayaran_rincian';

    protected $fillable = ['pembayaran_id', 'tagihan_siswa_id', 'jumlah'];

    protected $casts = [
        'jumlah' => 'integer',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(PembayaranSiswa::class, 'pembayaran_id');
    }

    public function tagihan()
    {
        return $this->belongsTo(TagihanSiswa::class, 'tagihan_siswa_id');
    }
}
