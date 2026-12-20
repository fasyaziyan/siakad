<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index siswa.id_kelas. Hampir semua halaman mencari siswa per kelas
 * (daftar siswa wali kelas, peringkat, jumlah siswa per kelas di dashboard,
 * input nilai), dan kolom ini tidak punya foreign key, jadi tanpa index ini
 * MySQL membaca seluruh tabel siswa setiap kali.
 *
 * Kalau database sudah punya index dengan kolom yang sama, migration ini
 * tidak melakukan apa pun.
 */
return new class extends Migration
{
    private const NAMA = 'siswa_id_kelas_index';

    public function up(): void
    {
        if (Schema::hasIndex('siswa', ['id_kelas'])) {
            return;
        }

        Schema::table('siswa', function (Blueprint $table) {
            $table->index('id_kelas', self::NAMA);
        });
    }

    public function down(): void
    {
        // Hanya hapus index yang dibuat migration ini.
        if (! Schema::hasIndex('siswa', self::NAMA)) {
            return;
        }

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropIndex(self::NAMA);
        });
    }
};
