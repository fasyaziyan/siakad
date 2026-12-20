<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use MilikSekolah;

    protected $primaryKey = 'id';
    protected $table = 'detnilai';
    protected $fillable = ['id_siswa', 'id_kelas', 'id_mapel', 'nilai', 'id_kuri', 'nilai_sas', 'deskripsi'];

    public $incrementing = false;

    /**
     * Pastikan ada baris nilai untuk setiap pasangan siswa x mapel di kurikulum
     * ini (sama seperti firstOrCreate per pasangan, tapi baris yang sudah ada
     * dicek dengan satu query). Nilai yang sudah ada tidak diubah; baris baru
     * dibuat dengan urutan yang sama seperti loop firstOrCreate dulu.
     *
     * @param  iterable<string>  $idSiswa
     * @param  iterable<string>  $idMapel
     */
    public static function siapkanBaris(iterable $idSiswa, iterable $idMapel, ?string $idKuri, ?string $idKelas): void
    {
        $idSiswa = collect($idSiswa)->values();
        $idMapel = collect($idMapel)->values();

        if ($idSiswa->isEmpty() || $idMapel->isEmpty()) {
            return;
        }

        // Kunci dibandingkan seperti di MySQL (tidak membedakan huruf besar/kecil
        // dan spasi di akhir), supaya tidak membuat baris yang ditolak unique index.
        $kunci = fn ($idSiswa, $idMapel) => mb_strtolower(rtrim((string) $idSiswa)).'|'.mb_strtolower(rtrim((string) $idMapel));

        $ada = static::where('id_kuri', $idKuri)
            ->whereIn('id_siswa', $idSiswa)
            ->whereIn('id_mapel', $idMapel)
            ->toBase()
            ->get(['id_siswa', 'id_mapel'])
            ->mapWithKeys(fn ($baris) => [$kunci($baris->id_siswa, $baris->id_mapel) => true])
            ->all();

        foreach ($idSiswa as $satuSiswa) {
            foreach ($idMapel as $satuMapel) {
                if (isset($ada[$kunci($satuSiswa, $satuMapel)])) {
                    continue;
                }

                static::create(['id_siswa' => $satuSiswa, 'id_mapel' => $satuMapel, 'id_kuri' => $idKuri, 'id_kelas' => $idKelas]);
                $ada[$kunci($satuSiswa, $satuMapel)] = true;
            }
        }
    }

    public function siswa(){
        return $this -> belongsTo(Siswa::class, 'id_siswa');
    }
    public function kelas(){
        return $this -> belongsTo(Kelas::class, 'id_kelas');
    }
    public function kurikulum(){
        return $this -> belongsTo(Kurikulum::class, 'id_kuri');
    }
}
