<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * Satu notifikasi untuk satu akun orang tua (modul notifikasi): tampil di
 * halaman orang tua mulai tampil_pada dan, kalau email_status menunggu,
 * dikirim lewat email oleh siakad:kirim-notifikasi. Lihat
 * App\Services\NotifikasiOrtu.
 */
class Notifikasi extends Model
{
    use MilikSekolah;
    use Prunable;

    protected $table = 'notifikasi';

    public const MENUNGGU = 'menunggu';
    public const TERKIRIM = 'terkirim';
    public const GAGAL = 'gagal';

    /** Email dicoba sekian kali sebelum dianggap gagal. */
    public const BATAS_COBA = 3;

    protected $fillable = [
        'sekolah_id', 'id_orang_tua', 'id_siswa', 'jenis', 'kunci', 'judul', 'isi', 'tautan', 'tampil_pada', 'email_status', 'push_status',
    ];

    protected $casts = [
        'tampil_pada' => 'datetime',
        'dibaca_pada' => 'datetime',
        'email_pada' => 'datetime',
        'email_coba' => 'integer',
        'push_pada' => 'datetime',
        'push_coba' => 'integer',
    ];

    public function orangTua()
    {
        return $this->belongsTo(OrangTua::class, 'id_orang_tua');
    }

    /** Notifikasi yang sudah boleh dilihat orang tua. */
    public function scopeTampil($query)
    {
        return $query->where($query->qualifyColumn('tampil_pada'), '<=', now());
    }

    public function scopeBelumDibaca($query)
    {
        return $query->tampil()->whereNull($query->qualifyColumn('dibaca_pada'));
    }

    public function prunable()
    {
        return static::where('tampil_pada', '<', now()->subDays(max(30, (int) config('siakad.notifikasi.simpan_hari', 180))));
    }

    public function ikon(): string
    {
        return match ($this->jenis) {
            'rapor' => 'icon-[lucide--book-open-check]',
            'alpa' => 'icon-[lucide--calendar-x-2]',
            'pengumuman' => 'icon-[lucide--megaphone]',
            'tagihan' => 'icon-[lucide--wallet]',
            default => 'icon-[lucide--bell]',
        };
    }
}
