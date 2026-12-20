<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data siswa dan guru yang dibutuhkan untuk rapor, ekspor (EMIS, Dapodik)
 * dan akun orang tua. Semua kolom baru boleh kosong; data lama tidak diubah.
 *
 * - siswa.nis: nomor induk sekolah, unik per sekolah.
 * - siswa.nik: NIK, disimpan terenkripsi (data pribadi anak, UU PDP).
 * - siswa.tanggal_masuk, siswa.telepon_ortu (nomor HP orang tua/wali).
 * - guru.nuptk: unik per sekolah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('nis', 30)->nullable()->after('nisn');
            $table->text('nik')->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->string('telepon_ortu', 20)->nullable();

            $table->unique(['sekolah_id', 'nis']);
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->string('nuptk', 16)->nullable()->after('nip');

            $table->unique(['sekolah_id', 'nuptk']);
        });
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->dropUnique(['sekolah_id', 'nuptk']);
            $table->dropColumn('nuptk');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropUnique(['sekolah_id', 'nis']);
            $table->dropColumn(['nis', 'nik', 'tanggal_masuk', 'telepon_ortu']);
        });
    }
};
