<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - harus_ganti_password di akun admin, guru dan siswa: akun dengan password
 *   dari admin (akun baru atau password yang direset) wajib menggantinya
 *   saat login. Akun yang sudah ada tidak dipaksa (nilai awal false).
 * - aktif di guru, kelas dan mapel: data master yang tidak dipakai lagi
 *   dinonaktifkan, bukan dihapus, supaya nilai dan rapot lama tetap utuh.
 *   Semua data yang ada tetap aktif.
 * - Email siswa boleh kosong: siswa login dengan NISN.
 */
return new class extends Migration
{
    public const AKUN = ['users', 'guru', 'siswa'];

    public const MASTER = ['guru', 'kelas', 'mapel'];

    public function up(): void
    {
        foreach (self::AKUN as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->boolean('harus_ganti_password')->default(false);
            });
        }

        foreach (self::MASTER as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->boolean('aktif')->default(true);
            });
        }

        Schema::table('siswa', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('siswa')->whereNull('email')->update(['email' => '']);
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });

        foreach (self::MASTER as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('aktif');
            });
        }

        foreach (self::AKUN as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('harus_ganti_password');
            });
        }
    }
};
