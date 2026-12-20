<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status siswa: aktif, lulus atau keluar (pindah sekolah, berhenti).
 *
 * - siswa.status: semua siswa yang sudah ada otomatis aktif (default kolom).
 * - siswa.tanggal_keluar: tanggal lulus atau keluar.
 * - siswa.keterangan_keluar: alasan atau keterangan, misalnya sekolah tujuan.
 *
 * Siswa yang lulus atau keluar tetap menyimpan id_kelas terakhirnya, jadi
 * data lama tetap valid. Rapotnya tetap dibaca dari riwayat_kelas.
 *
 * Hanya menambah kolom (status punya default, dua lainnya nullable) dan satu
 * index. Data lama tidak diubah.
 */
return new class extends Migration
{
    private const INDEX = 'siswa_status_id_kelas_index';

    public function up(): void
    {
        if (! Schema::hasColumn('siswa', 'status')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('status', 10)->default('aktif');
                $table->date('tanggal_keluar')->nullable();
                $table->string('keterangan_keluar')->nullable();
            });
        }

        if (! Schema::hasIndex('siswa', self::INDEX)) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->index(['status', 'id_kelas'], self::INDEX);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('siswa', self::INDEX)) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->dropIndex(self::INDEX);
            });
        }

        if (Schema::hasColumn('siswa', 'status')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->dropColumn(['status', 'tanggal_keluar', 'keterangan_keluar']);
            });
        }
    }
};
