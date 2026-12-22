<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Support\WaktuSekolah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jadwal input nilai. Status:
 * - Inactive: menunggu tanggal mulai, terbuka sendiri saat tanggalnya tiba.
 * - Active: dibuka (oleh tanggal atau oleh admin lebih awal), tertutup sendiri
 *   setelah tanggal selesai.
 * - Disabled: selesai atau ditutup admin.
 *
 * Buka-tutupnya dihitung dari tanggal saat dibaca (scopeBuka), jadi tidak
 * bergantung pada cron `update:status`. Perintah itu tetap memperbarui
 * kolom status untuk tampilan di halaman jadwal.
 */
class Jadwal extends Model
{
    use MilikSekolah;

    public const BELUM = 'Inactive';

    public const AKTIF = 'Active';

    public const SELESAI = 'Disabled';

    protected $table = 'jadwal';
    protected $fillable = ['judul', 'keterangan', 'tanggal_mulai', 'tanggal_selesai', 'status'];
    protected $primaryKey = 'id';
    public $incrementing = false;

    /** Jadwal yang sedang membuka input nilai di sekolah aktif, menurut jam sekolah itu. */
    public function scopeBuka(Builder $query): Builder
    {
        $sekarang = WaktuSekolah::sekarang()->format('Y-m-d H:i:s');

        return $query->where('tanggal_selesai', '>', $sekarang)
            ->where(fn (Builder $q) => $q->where('status', self::AKTIF)
                ->orWhere(fn (Builder $q) => $q->where('status', self::BELUM)->where('tanggal_mulai', '<=', $sekarang)));
    }

    /** Input nilai guru sedang dibuka. */
    public static function adaYangBuka(): bool
    {
        return static::query()->buka()->exists();
    }
}
