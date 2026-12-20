<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Kurikulum extends Model
{
    use MilikSekolah;

    protected $table = 'kurikulum';

    protected $primaryKey = 'id_kuri';

    protected $fillable = ['tahun_ajaran', 'semester'];
    public $incrementing = false;
    protected $keyType = 'string';
    public function rapot(){
        return $this -> hasMany(Rapot::class, 'id_kuri', 'id_kuri');
    }
    public function kelas(){
        return $this -> hasMany(Kelas::class, 'id_kuri', 'id_kuri');
    }
    public function nilai(){
        return $this -> hasMany(Nilai::class, 'id_kuri', 'id_kuri');
    }

    /**
     * Kurikulum (semester) yang sudah dipakai: ada nilai terisi, ada rapot
     * yang berisi catatan, absensi atau KKM, atau rapot semester ini sudah
     * dikunci. Tahun ajaran dan semesternya tidak boleh diedit lagi, karena
     * rapot lama ikut berubah. Yang boleh hanya membuat kurikulum baru.
     */
    public function sudahDipakai(): bool
    {
        if (DB::table('detnilai')->where('id_kuri', $this->id_kuri)->whereNotNull('nilai')->exists()) {
            return true;
        }

        $rapotBerisi = DB::table('rapot')->where('id_kuri', $this->id_kuri)
            ->where(function ($q) {
                $q->whereRaw("TRIM(COALESCE(keterangan, '')) <> ''")
                    ->orWhereNotNull('sakit')->orWhereNotNull('izin')->orWhereNotNull('alpa')
                    ->orWhereRaw("TRIM(COALESCE(n_tik, '')) <> ''");
                if (Schema::hasColumn('rapot', 'kkm')) {
                    $q->orWhereNotNull('kkm');
                }
            })
            ->exists();
        if ($rapotBerisi) {
            return true;
        }

        return Schema::hasTable('riwayat_kelas')
            && DB::table('riwayat_kelas')->where('id_kuri', $this->id_kuri)->whereNotNull('dikunci_at')->exists();
    }

    /**
     * Data yang masih menunjuk ke kurikulum ini, per jenis. Kurikulum yang
     * masih dipakai di mana pun tidak boleh dihapus.
     *
     * @return array<string, int>
     */
    public function pemakaian(): array
    {
        $tabel = ['kelas' => 'kelas', 'nilai' => 'detnilai', 'rapot' => 'rapot'];
        if (Schema::hasTable('riwayat_kelas')) {
            $tabel['riwayat kelas siswa'] = 'riwayat_kelas';
        }

        return collect($tabel)
            ->map(fn ($t) => DB::table($t)->where('id_kuri', $this->id_kuri)->count())
            ->filter()
            ->all();
    }
}
