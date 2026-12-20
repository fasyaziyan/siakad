<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Mapel extends Model
{
    use BisaNonaktif, MilikSekolah;

    protected $table = 'mapel';

    protected $primaryKey = 'id_mapel';

    protected $fillable = ['nama_mapel', 'id_mata_pelajaran', 'id_guru', 'id_kelas'];
    public $incrementing = false;
    protected $keyType = 'string';

    protected static function booted(): void
    {
        // Mapel lama memakai id MPL-xxxxxx; mapel baru memakai ULID (jalan di
        // semua database, tanpa membaca id terbesar dulu).
        static::creating(function (Mapel $mapel) {
            $mapel->id_mapel ??= (string) Str::ulid();
        });

        // Nama mapel selalu sama dengan nama mata pelajaran di katalog.
        static::saving(function (Mapel $mapel) {
            if ($mapel->id_mata_pelajaran && ($mapel->isDirty('id_mata_pelajaran') || ! $mapel->nama_mapel)) {
                $nama = MataPelajaran::whereKey($mapel->id_mata_pelajaran)->value('nama');
                if ($nama !== null) {
                    $mapel->nama_mapel = $nama;
                }
            }
        });
    }

    public function mataPelajaran(){
        return $this -> belongsTo(MataPelajaran::class, 'id_mata_pelajaran');
    }
    public function guru(){
        return $this -> belongsTo(Guru::class, 'id_guru');
    }
    public function kelas(){
        return $this -> belongsTo(Kelas::class, 'id_kelas');
    }

    /**
     * Jumlah nilai terisi untuk mapel ini, di semester mana pun. Mapel yang
     * sudah punya nilai tidak boleh dihapus, supaya nilai siswa tidak
     * kehilangan mapelnya (detnilai.id_mapel akan jadi kosong).
     */
    public function jumlahNilai(): int
    {
        return Nilai::where('id_mapel', $this->id_mapel)->whereNotNull('nilai')->count();
    }
}
