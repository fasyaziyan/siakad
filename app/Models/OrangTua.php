<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Support\NomorHp;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun orang tua atau wali siswa (modul ortu). Login dengan nomor HP, unik
 * per sekolah. Satu akun bisa tertaut ke beberapa anak (orang_tua_siswa),
 * misalnya kakak beradik dengan nomor HP orang tua yang sama.
 */
class OrangTua extends Authenticatable
{
    use MilikSekolah;

    protected $table = 'orang_tua';

    protected $fillable = ['nama', 'telepon', 'password', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'aktif' => 'boolean',
        'harus_ganti_password' => 'boolean',
        'terakhir_login_at' => 'datetime',
    ];

    /** Anak yang tertaut, urut nama. */
    public function anak()
    {
        return $this->belongsToMany(Siswa::class, 'orang_tua_siswa', 'id_orang_tua', 'id_siswa')
            ->withTimestamps()->orderBy('siswa.nama');
    }

    /** Anak yang masih bersekolah, dengan kelasnya. */
    public function anakAktif()
    {
        return $this->anak()->where('siswa.status', Siswa::AKTIF)->with('kelas.tingkat')->get();
    }

    public function teleponTampil(): string
    {
        return NomorHp::tampil($this->telepon);
    }
}
