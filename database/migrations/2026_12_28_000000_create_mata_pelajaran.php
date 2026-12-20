<?php

use App\Support\KatalogMapel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master mata pelajaran (katalog) per sekolah.
 *
 * - mata_pelajaran: satu baris per mata pelajaran sekolah (kode singkat,
 *   nama, kelompok, urutan di rapor, aktif). Kode dan nama unik per sekolah.
 * - mapel.id_mata_pelajaran: baris mapel sekarang adalah penugasan mengajar,
 *   yaitu mata pelajaran di satu kelas dengan gurunya. nama_mapel tetap
 *   disimpan dan selalu disamakan dengan nama di katalog.
 *
 * Data yang sudah ada: mapel dengan nama yang sama (huruf besar/kecil,
 * spasi dan tanda baca diabaikan) di satu sekolah dijadikan satu mata
 * pelajaran, dengan ejaan nama yang paling sering dipakai (nama_mapel
 * ikut disamakan). Kode, kelompok dan urutan ditebak dari nama dan bisa
 * diubah admin. Tidak ada baris mapel, nilai atau rapot yang dihapus. Rapot
 * yang sudah dikunci memakai nama mapel yang disalin saat dikunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->string('kode', 20);
            $table->string('nama');
            $table->string('kelompok', 20)->default('umum');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['sekolah_id', 'kode']);
            $table->unique(['sekolah_id', 'nama']);
        });

        Schema::table('mapel', function (Blueprint $table) {
            $table->unsignedBigInteger('id_mata_pelajaran')->nullable()->after('nama_mapel');
            $table->foreign('id_mata_pelajaran')->references('id')->on('mata_pelajaran');
        });

        $this->isiDariMapelLama();
    }

    private function isiDariMapelLama(): void
    {
        $perSekolah = DB::table('mapel')->orderBy('created_at')->orderBy('id_mapel')
            ->get(['id_mapel', 'nama_mapel', 'sekolah_id'])
            ->groupBy('sekolah_id');

        foreach ($perSekolah as $sekolahId => $mapel) {
            $terpakai = [];
            $grup = $mapel->groupBy(fn ($m) => KatalogMapel::normal((string) $m->nama_mapel) ?: '-');

            foreach ($grup as $baris) {
                // Ejaan yang paling sering dipakai jadi nama di katalog.
                $nama = trim((string) $baris->countBy(fn ($m) => trim((string) $m->nama_mapel))->sortDesc()->keys()->first()) ?: 'Tanpa nama';
                [$kode, $kelompok] = KatalogMapel::tebak($nama);
                $kode = KatalogMapel::kodeUnik($kode, $terpakai);
                $terpakai[$kode] = true;

                $id = DB::table('mata_pelajaran')->insertGetId([
                    'sekolah_id' => $sekolahId,
                    'kode' => $kode,
                    'nama' => $nama,
                    'kelompok' => $kelompok,
                    'urutan' => KatalogMapel::urutan($kode),
                    'aktif' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('mapel')->whereIn('id_mapel', $baris->pluck('id_mapel'))
                    ->update(['id_mata_pelajaran' => $id, 'nama_mapel' => $nama]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('mapel', function (Blueprint $table) {
            $table->dropForeign(['id_mata_pelajaran']);
            $table->dropColumn('id_mata_pelajaran');
        });

        Schema::dropIfExists('mata_pelajaran');
    }
};
