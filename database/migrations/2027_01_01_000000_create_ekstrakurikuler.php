<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ekstrakurikuler di rapor (tahap 3).
 *
 * - ekstrakurikuler: kegiatan sekolah (misalnya Pramuka, yang wajib menurut
 *   Permendikdasmen 13/2025), pembinanya (guru), wajib atau pilihan, aktif.
 * - anggota_ekskul: siswa yang ikut satu kegiatan di satu semester (id_kuri,
 *   semester kelas siswa saat ditambahkan), dengan predikat dan keterangan
 *   untuk rapor. snapshot_nama: nama kegiatan, disalin saat rapot dikunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ekstrakurikuler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->string('nama');
            $table->string('id_pembina', 36)->nullable();
            $table->boolean('wajib')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['sekolah_id', 'nama']);
        });

        Schema::create('anggota_ekskul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('id_ekskul')->constrained('ekstrakurikuler');
            $table->uuid('id_siswa');
            $table->uuid('id_kuri');
            $table->string('predikat', 2)->nullable();
            $table->string('keterangan', 500)->nullable();
            $table->string('snapshot_nama')->nullable();
            $table->timestamps();

            $table->unique(['id_ekskul', 'id_siswa', 'id_kuri']);
            $table->index(['id_siswa', 'id_kuri']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_ekskul');
        Schema::dropIfExists('ekstrakurikuler');
    }
};
