<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use App\Models\Concerns\PunyaPemakaian;
use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    use BisaNonaktif, MilikSekolah, PunyaPemakaian;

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

    public static function kolomPemakaian(): array
    {
        return [
            'siswa' => ['siswa', 'id_kelas'],
            'mapel' => ['mapel', 'id_kelas'],
            'nilai' => ['detnilai', 'id_kelas'],
            'rapot' => ['rapot', 'id_kelas'],
            'riwayat kelas siswa' => ['riwayat_kelas', 'id_kelas'],
            'presensi' => ['presensi', 'id_kelas'],
            'penerbitan rapor' => ['penerbitan_rapor', 'id_kelas'],
            'kokurikuler' => ['kokurikuler_kelas', 'id_kelas'],
            'tagihan' => ['tagihan_siswa', 'id_kelas'],
            'pengumuman' => ['pengumuman', 'id_kelas'],
            'detail kelas' => ['detail_kelas', 'id_kelas'],
        ];
    }
}
