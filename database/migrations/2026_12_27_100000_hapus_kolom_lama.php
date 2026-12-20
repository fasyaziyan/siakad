<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus kolom sisa kode lama:
 *
 * - level di users, guru dan siswa: peran sudah ditentukan dari tabel dan
 *   guard login (admin, guru, siswa), kolom ini hanya diisi dan tidak dibaca.
 * - rapot.n_tik: nilai Informatika dari modul rapot lama (dihapus di
 *   PR sebelumnya), tidak ditampilkan atau diisi lagi di mana pun.
 *
 * Kalau masih ada rapot yang berisi n_tik, migration ini berhenti tanpa
 * mengubah apa pun, supaya nilai lama tidak hilang diam-diam. Lihat
 * docs/multi-sekolah.md untuk cara menyimpannya dulu.
 */
return new class extends Migration
{
    public const LEVEL = ['users' => 'admin', 'guru' => 'guru', 'siswa' => 'siswa'];

    public function up(): void
    {
        if (Schema::hasColumn('rapot', 'n_tik')) {
            $terisi = DB::table('rapot')->whereRaw("TRIM(COALESCE(n_tik, '')) <> ''")->count();
            if ($terisi > 0) {
                throw new RuntimeException(
                    "Migration dibatalkan: {$terisi} baris rapot masih berisi nilai Informatika lama (kolom n_tik). "
                    .'Simpan dulu nilainya (lihat docs/multi-sekolah.md, bagian Kolom lama), lalu kosongkan kolom itu dan jalankan migrate lagi.'
                );
            }

            Schema::table('rapot', function (Blueprint $table) {
                $table->dropColumn('n_tik');
            });
        }

        foreach (array_keys(self::LEVEL) as $tabel) {
            if (Schema::hasColumn($tabel, 'level')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->dropColumn('level');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::LEVEL as $tabel => $level) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->string('level')->nullable();
            });
            DB::table($tabel)->update(['level' => $level]);
        }

        Schema::table('rapot', function (Blueprint $table) {
            $table->string('n_tik')->nullable();
        });
    }
};
