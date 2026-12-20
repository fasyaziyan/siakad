<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Pengelola siakad (super admin). Tidak terikat sekolah: login di /pengelola
 * dengan guard "pengelola", dan di sana semua sekolah terlihat.
 */
class Pengelola extends Authenticatable
{
    protected $table = 'pengelola';

    protected $fillable = ['nama', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
    ];
}
