<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use MilikSekolah;

    protected $primaryKey = 'id';
    protected $table = 'detnilai';
    protected $fillable = ['nisn', 'id_kelas', 'id_mapel', 'nilai', 'id_kuri'];

    public $incrementing = false;

    /**
     * Pastikan ada baris nilai untuk setiap pasangan siswa x mapel di kurikulum
     * ini (sama seperti firstOrCreate per pasangan, tapi baris yang sudah ada
     * dicek dengan satu query). Nilai yang sudah ada tidak diubah; baris baru
     * dibuat dengan urutan yang sama seperti loop firstOrCreate dulu.
     *
     * @param  iterable<string>  $nisn
     * @param  iterable<string>  $idMapel
     */
    public static function siapkanBaris(iterable $nisn, iterable $idMapel, ?string $idKuri, ?string $idKelas): void
    {
        $nisn = collect($nisn)->values();
        $idMapel = collect($idMapel)->values();

        if ($nisn->isEmpty() || $idMapel->isEmpty()) {
            return;
        }

        // Kunci dibandingkan seperti di MySQL (tidak membedakan huruf besar/kecil
        // dan spasi di akhir), supaya tidak membuat baris yang ditolak unique index.
        $kunci = fn ($nisn, $idMapel) => mb_strtolower(rtrim((string) $nisn)).'|'.mb_strtolower(rtrim((string) $idMapel));

        $ada = static::where('id_kuri', $idKuri)
            ->whereIn('nisn', $nisn)
            ->whereIn('id_mapel', $idMapel)
            ->toBase()
            ->get(['nisn', 'id_mapel'])
            ->mapWithKeys(fn ($baris) => [$kunci($baris->nisn, $baris->id_mapel) => true])
            ->all();

        foreach ($nisn as $satuNisn) {
            foreach ($idMapel as $satuMapel) {
                if (isset($ada[$kunci($satuNisn, $satuMapel)])) {
                    continue;
                }

                static::create(['nisn' => $satuNisn, 'id_mapel' => $satuMapel, 'id_kuri' => $idKuri, 'id_kelas' => $idKelas]);
                $ada[$kunci($satuNisn, $satuMapel)] = true;
            }
        }
    }

    public function siswa(){
        return $this -> belongsTo(Siswa::class, 'nisn');
    }
    public function kelas(){
        return $this -> belongsTo(Kelas::class, 'id_kelas');
    }
    public function kurikulum(){
        return $this -> belongsTo(Kurikulum::class, 'id_kuri');
    }
}
