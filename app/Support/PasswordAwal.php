<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Password awal untuk akun guru dan siswa baru.
 *
 * Dulu password awal adalah nama depan + "123", jadi siapa pun yang tahu
 * nama seseorang bisa masuk ke akunnya. Sekarang dibuat acak dan
 * ditampilkan sekali ke admin setelah data disimpan.
 */
class PasswordAwal
{
    public static function buat(): string
    {
        // Tanpa simbol supaya mudah diketik siswa; 10 huruf dan angka acak.
        return Str::password(10, symbols: false);
    }

    /** Pola password awal lama, dipakai perintah siakad:password-default. */
    public static function polaLama(string $nama): string
    {
        return strtok($nama, ' ').'123';
    }
}
