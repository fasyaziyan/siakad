<?php

namespace App\Support;

use App\Models\Sekolah;
use Closure;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Sekolah yang sedang dibuka. Di request web diisi oleh middleware
 * TentukanSekolah dari alamat yang dipakai. Di perintah artisan biasanya
 * kosong: query model tidak disaring dan data semua sekolah terbaca.
 *
 * Satu instance per request (scoped di container).
 */
class SekolahAktif
{
    private ?Sekolah $sekolah = null;

    public static function instance(): self
    {
        return app(self::class);
    }

    public static function set(?Sekolah $sekolah): void
    {
        static::instance()->sekolah = $sekolah;
    }

    public static function get(): ?Sekolah
    {
        return static::instance()->sekolah;
    }

    public static function id(): ?int
    {
        return static::get()?->getKey();
    }

    /**
     * Jalankan $callback dengan sekolah tertentu sebagai sekolah aktif, lalu
     * kembalikan sekolah sebelumnya.
     */
    public static function pakai(?Sekolah $sekolah, Closure $callback): mixed
    {
        $sebelumnya = static::get();
        static::set($sekolah);

        try {
            return $callback($sekolah);
        } finally {
            static::set($sebelumnya);
        }
    }

    /**
     * Aturan validasi exists yang hanya menerima baris milik sekolah aktif,
     * supaya form tidak bisa menunjuk kelas, guru atau semester sekolah lain.
     */
    public static function exists(string $tabel, string $kolom): Exists
    {
        $rule = new Exists($tabel, $kolom);

        return static::id() === null ? $rule : $rule->where('sekolah_id', static::id());
    }

    /** Aturan validasi unique di dalam sekolah aktif. */
    public static function unique(string $tabel, string $kolom): Unique
    {
        $rule = new Unique($tabel, $kolom);

        return static::id() === null ? $rule : $rule->where('sekolah_id', static::id());
    }
}
