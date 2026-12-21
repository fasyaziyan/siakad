<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;

/**
 * Jenis tagihan sekolah, misalnya SPP (bulanan), daftar ulang atau seragam
 * (sekali). Nominal di sini hanya bawaan saat menerbitkan; tagihan yang
 * sudah terbit tidak ikut berubah kalau nominalnya diganti.
 */
class JenisTagihan extends Model
{
    use MilikSekolah;

    protected $table = 'jenis_tagihan';

    public const BULANAN = 'bulanan';
    public const SEKALI = 'sekali';

    public const PERIODE = [
        self::BULANAN => 'Bulanan',
        self::SEKALI => 'Sekali',
    ];

    protected $fillable = ['nama', 'periode', 'nominal', 'aktif'];

    protected $casts = [
        'nominal' => 'integer',
        'aktif' => 'boolean',
    ];

    public function tagihan()
    {
        return $this->hasMany(TagihanSiswa::class, 'jenis_tagihan_id');
    }

    public function scopeAktif($query)
    {
        return $query->where($query->qualifyColumn('aktif'), true);
    }

    public function bulanan(): bool
    {
        return $this->periode === self::BULANAN;
    }

    public function namaPeriode(): string
    {
        return self::PERIODE[$this->periode] ?? $this->periode;
    }

    public function rupiah(): string
    {
        return Rupiah::format($this->nominal);
    }
}
