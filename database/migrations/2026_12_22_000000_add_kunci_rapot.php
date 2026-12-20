<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci rapot di akhir semester.
 *
 * - rapot.kkm: KKM yang berlaku saat rapot dikunci, supaya mengubah KKM
 *   sekolah tidak mengubah status tuntas rapot lama.
 * - detnilai.snapshot_nama_mapel, detnilai.snapshot_nip_guru: nama mapel dan
 *   NIP guru saat rapot dikunci, supaya edit atau hapus mapel tidak mengubah
 *   rapot lama. Pakai awalan snapshot_ karena kolom bernama nama_mapel di
 *   detnilai akan menimpa nama mapel di query rapot yang menggabungkan mapel
 *   dan detnilai.
 * - riwayat_kelas.dibuka_at: kapan admin membuka kunci rapot semester itu.
 *   Rapot yang sengaja dibuka tidak ikut dikunci lagi oleh siakad:kunci-rapot.
 * - log_kunci_rapot: catatan siapa mengunci atau membuka rapot, kapan, dan
 *   alasannya.
 *
 * Hanya menambah kolom nullable dan satu tabel. Data lama tidak diubah;
 * rapot semester lalu dikunci dengan `php artisan siakad:kunci-rapot`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rapot', 'kkm')) {
            Schema::table('rapot', function (Blueprint $table) {
                $table->integer('kkm')->nullable();
            });
        }

        if (! Schema::hasColumn('detnilai', 'snapshot_nama_mapel')) {
            Schema::table('detnilai', function (Blueprint $table) {
                $table->string('snapshot_nama_mapel')->nullable();
                $table->string('snapshot_nip_guru', 36)->nullable();
            });
        }

        if (! Schema::hasColumn('riwayat_kelas', 'dibuka_at')) {
            Schema::table('riwayat_kelas', function (Blueprint $table) {
                $table->timestamp('dibuka_at')->nullable();
            });
        }

        if (! Schema::hasTable('log_kunci_rapot')) {
            Schema::create('log_kunci_rapot', function (Blueprint $table) {
                $table->id();
                $table->string('nisn', 36);
                $table->string('id_kuri', 36);
                $table->string('aksi', 10);
                $table->string('alasan')->nullable();
                $table->string('oleh')->nullable();
                $table->timestamps();

                $table->index(['nisn', 'id_kuri'], 'log_kunci_rapot_nisn_id_kuri_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('log_kunci_rapot');

        if (Schema::hasColumn('riwayat_kelas', 'dibuka_at')) {
            Schema::table('riwayat_kelas', function (Blueprint $table) {
                $table->dropColumn('dibuka_at');
            });
        }

        if (Schema::hasColumn('detnilai', 'snapshot_nama_mapel')) {
            Schema::table('detnilai', function (Blueprint $table) {
                $table->dropColumn(['snapshot_nama_mapel', 'snapshot_nip_guru']);
            });
        }

        if (Schema::hasColumn('rapot', 'kkm')) {
            Schema::table('rapot', function (Blueprint $table) {
                $table->dropColumn('kkm');
            });
        }
    }
};
