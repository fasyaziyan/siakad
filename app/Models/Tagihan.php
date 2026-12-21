<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tagihan langganan ke satu sekolah. Dibayar manual (transfer atau QRIS) lalu
 * ditandai lunas oleh pengelola; tagihan lunas memperpanjang langganan sampai
 * periode_sampai. Tidak memakai MilikSekolah: dikelola di area pengelola,
 * dan admin sekolah hanya membaca tagihan sekolahnya sendiri.
 */
class Tagihan extends Model
{
    protected $table = 'tagihan';

    public const BELUM = 'belum';
    public const LUNAS = 'lunas';
    public const BATAL = 'batal';

    public const STATUS = [
        self::BELUM => 'Belum dibayar',
        self::LUNAS => 'Lunas',
        self::BATAL => 'Dibatalkan',
    ];

    protected $fillable = [
        'sekolah_id', 'nama_sekolah', 'keterangan', 'nominal', 'periode_mulai', 'periode_sampai',
        'jatuh_tempo', 'catatan',
    ];

    protected $casts = [
        'nominal' => 'integer',
        'periode_mulai' => 'date',
        'periode_sampai' => 'date',
        'jatuh_tempo' => 'date',
        'dibayar_pada' => 'date',
    ];

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    /** Nomor berikutnya: INV-2027-0001, urut per tahun. */
    public static function nomorBaru(): string
    {
        $awalan = 'INV-'.now()->format('Y').'-';
        $terakhir = DB::table('tagihan')->where('nomor', 'like', $awalan.'%')->max('nomor');
        $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    public function rupiah(): string
    {
        return 'Rp '.number_format($this->nominal, 0, ',', '.');
    }

    public function namaStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function terlambat(): bool
    {
        return $this->status === self::BELUM && $this->jatuh_tempo !== null && $this->jatuh_tempo->lt(\App\Support\WaktuSekolah::hariIni());
    }
}
