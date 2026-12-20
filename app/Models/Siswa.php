<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Siswa extends Authenticatable
{
    use Notifiable;
    protected $table = 'siswa';

    protected $primaryKey = 'nisn';
    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'email', 'password', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'telepon','agama','nama_ayah','nama_ibu', 'id_kelas', 'level', 'foto'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Riwayat kelas ikut dicatat setiap kali siswa dibuat atau pindah kelas,
     * supaya rapot semester lalu tetap terbaca dari kelas lamanya.
     */
    protected static function booted(): void
    {
        static::created(fn (Siswa $siswa) => RiwayatKelas::catatSekarang($siswa));

        static::updated(function (Siswa $siswa) {
            if ($siswa->wasChanged('nisn')) {
                RiwayatKelas::where('nisn', $siswa->getOriginal('nisn'))->update(['nisn' => $siswa->nisn]);
            }

            if ($siswa->wasChanged('id_kelas')) {
                $kelasLama = $siswa->getOriginal('id_kelas');
                $kuriLama = Kelas::whereKey($kelasLama)->value('id_kuri');
                $kuriBaru = Kelas::whereKey($siswa->id_kelas)->value('id_kuri');

                // Pindah ke semester lain: semester lama ditutup di kelas lamanya.
                // Pindah di semester yang sama: dicatat di kelas yang baru saja.
                if ($kuriLama !== $kuriBaru) {
                    RiwayatKelas::tutupSemester($siswa->nisn, $kelasLama, $kuriLama);
                }
                RiwayatKelas::catatSekarang($siswa);
            }
        });

        static::deleted(fn (Siswa $siswa) => RiwayatKelas::where('nisn', $siswa->nisn)->delete());
    }

    public function riwayatKelas(){
        return $this -> hasMany(RiwayatKelas::class, 'nisn', 'nisn');
    }

    public function rapot(){
        return $this -> hasMany(Rapot::class, 'nisn', 'nisn');
    }
    public function kelas(){
        return $this -> belongsTo(Kelas::class, 'id_kelas');
    }
}
