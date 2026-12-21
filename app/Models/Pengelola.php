<?php

namespace App\Models;

use App\Support\Totp;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Pengelola siakad (super admin). Tidak terikat sekolah: login di /pengelola
 * dengan guard "pengelola", dan di sana semua sekolah terlihat.
 *
 * Login pengelola wajib verifikasi dua langkah (kode dari aplikasi
 * authenticator), karena satu akun ini bisa membuka data semua sekolah.
 */
class Pengelola extends Authenticatable
{
    protected $table = 'pengelola';

    protected $fillable = ['nama', 'email', 'password'];

    protected $hidden = ['password', 'remember_token', 'dua_langkah_rahasia'];

    protected $casts = [
        'password' => 'hashed',
        'dua_langkah_rahasia' => 'encrypted',
        'dua_langkah_aktif_at' => 'datetime',
        'dua_langkah_terakhir' => 'integer',
    ];

    public function pakaiDuaLangkah(): bool
    {
        return $this->dua_langkah_aktif_at !== null && $this->dua_langkah_rahasia !== null;
    }

    /**
     * Cek kode authenticator dan catat langkah waktunya, supaya kode yang sama
     * tidak bisa dipakai lagi.
     */
    public function cekKodeDuaLangkah(string $kode): bool
    {
        if (! $this->pakaiDuaLangkah()) {
            return false;
        }

        $langkah = Totp::cek($this->dua_langkah_rahasia, $kode, $this->dua_langkah_terakhir);
        if ($langkah === null) {
            return false;
        }

        $this->forceFill(['dua_langkah_terakhir' => $langkah])->save();

        return true;
    }

    /** Aktifkan dengan kunci yang sudah dicoba lewat kode pertama. */
    public function aktifkanDuaLangkah(string $rahasia, int $langkah): void
    {
        $this->forceFill([
            'dua_langkah_rahasia' => $rahasia,
            'dua_langkah_aktif_at' => now(),
            'dua_langkah_terakhir' => $langkah,
        ])->save();
    }

    /** Hapus verifikasi dua langkah (perintah siakad:pengelola --reset-dua-langkah). */
    public function hapusDuaLangkah(): void
    {
        $this->forceFill([
            'dua_langkah_rahasia' => null,
            'dua_langkah_aktif_at' => null,
            'dua_langkah_terakhir' => null,
        ])->save();
    }
}
