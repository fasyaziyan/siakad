<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Mapel extends Model
{
    use BisaNonaktif, MilikSekolah;

    protected $table = 'mapel';

    protected $primaryKey = 'id_mapel';

    protected $fillable = ['nama_mapel', 'id_guru', 'id_kelas'];
    public $incrementing = false;
    protected $keyType = 'string';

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
