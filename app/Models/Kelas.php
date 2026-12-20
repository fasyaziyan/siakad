<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    use BisaNonaktif, MilikSekolah;

    protected $table = 'kelas';

    protected $primaryKey = 'id_kelas';
    protected $fillable = ['nama_kelas', 'id_wali', 'id_tingkat', 'id_kuri'];

    public $incrementing = false;
    protected $keyType = 'string';
    /**
     * Saat kurikulum (semester) kelas diganti, semester lama siswanya ditutup
     * di kelas ini dan semester baru dicatat.
     */
    protected static function booted(): void
    {
        static::updated(function (Kelas $kelas) {
            if (! $kelas->wasChanged('id_kuri')) {
                return;
            }

            $kuriLama = $kelas->getOriginal('id_kuri');
            Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->get()->each(function (Siswa $siswa) use ($kelas, $kuriLama) {
                RiwayatKelas::tutupSemester($siswa->id_siswa, $kelas->id_kelas, $kuriLama);
                RiwayatKelas::catatSekarang($siswa);
            });
        });
    }

    public function siswa(){
        return $this -> hasMany(Siswa::class, 'id_kelas', 'id_kelas');
    }
    public function mapel(){
        return $this -> hasMany(Mapel::class, 'id_kelas', 'id_kelas');
    }
    public function rapot(){
        return $this -> hasMany(Rapot::class, 'id_kelas', 'id_kelas');
    }
    /** Wali kelas. */
    public function guru(){
        return $this -> belongsTo(Guru::class, 'id_wali' );
    }
    public function tingkat(){
        return $this -> belongsTo(Tingkat::class, 'id_tingkat' );
    }
    public function kurikulum(){
        return $this -> belongsTo(Kurikulum::class, 'id_kuri' );
    }

}