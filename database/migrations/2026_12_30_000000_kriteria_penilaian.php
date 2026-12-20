<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu KKM untuk semua mapel diganti kriteria per mata pelajaran (tahap 3).
 *
 * - mata_pelajaran.kriteria: kriteria ketercapaian mata pelajaran itu, boleh
 *   kosong (memakai kriteria bawaan sekolah).
 * - Kriteria bawaan dan batas predikat disimpan di
 *   sekolah.pengaturan['penilaian']. KKM yang sudah diatur sekolah (tabel
 *   kkm, satu baris per sekolah) dipindah ke sana sebagai kriteria bawaan,
 *   lalu tabel kkm dihapus.
 * - detnilai.snapshot_kriteria: kriteria mapel itu, disalin saat rapot
 *   dikunci. Rapot yang dikunci sebelum ini tetap memakai rapot.kkm.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->unsignedTinyInteger('kriteria')->nullable()->after('urutan');
        });

        Schema::table('detnilai', function (Blueprint $table) {
            $table->unsignedTinyInteger('snapshot_kriteria')->nullable();
        });

        if (Schema::hasTable('kkm')) {
            $kkm = DB::table('kkm')->orderBy('id')->get()->unique('sekolah_id');
            foreach ($kkm as $baris) {
                $sekolah = DB::table('sekolah')->where('id', $baris->sekolah_id)->first();
                if ($sekolah === null) {
                    continue;
                }
                $pengaturan = json_decode((string) $sekolah->pengaturan, true) ?: [];
                $pengaturan['penilaian'] = array_merge($pengaturan['penilaian'] ?? [], [
                    'kriteria' => max(0, min(100, (int) $baris->set_kkm)),
                ]);
                DB::table('sekolah')->where('id', $sekolah->id)->update(['pengaturan' => json_encode($pengaturan)]);
            }

            Schema::drop('kkm');
        }
    }

    public function down(): void
    {
        Schema::create('kkm', function (Blueprint $table) {
            $table->id();
            $table->integer('set_kkm');
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id');
            $table->index('sekolah_id', 'kkm_sekolah_id_index');
            $table->foreign('sekolah_id', 'kkm_sekolah_id_foreign')->references('id')->on('sekolah');
        });

        foreach (DB::table('sekolah')->orderBy('id')->get() as $sekolah) {
            $pengaturan = json_decode((string) $sekolah->pengaturan, true) ?: [];
            $kriteria = $pengaturan['penilaian']['kriteria'] ?? null;
            if ($kriteria === null) {
                continue;
            }
            DB::table('kkm')->insert([
                'set_kkm' => (int) $kriteria, 'sekolah_id' => $sekolah->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            unset($pengaturan['penilaian']);
            DB::table('sekolah')->where('id', $sekolah->id)->update(['pengaturan' => $pengaturan === [] ? null : json_encode($pengaturan)]);
        }

        Schema::table('detnilai', function (Blueprint $table) {
            $table->dropColumn('snapshot_kriteria');
        });

        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->dropColumn('kriteria');
        });
    }
};
