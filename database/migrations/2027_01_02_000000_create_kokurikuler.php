<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kokurikuler di rapor (tahap 3), pengganti P5 sejak tahun ajaran 2025/2026.
 *
 * - kokurikuler: kegiatan satu semester (id_kuri) dengan koordinator (guru),
 *   tema, dan dimensi yang dinilai (dimensi profil lulusan; madrasah juga
 *   Panca Cinta), disimpan sebagai daftar kode di kolom dimensi.
 * - kokurikuler_kelas: kelas yang ikut kegiatan itu.
 * - nilai_kokurikuler: capaian satu siswa per dimensi (kode capaian) dan
 *   deskripsinya. Deskripsi kosong dibuat otomatis dari capaian; disalin saat
 *   rapot dikunci, bersama nama kegiatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kokurikuler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->uuid('id_kuri');
            $table->string('nama');
            $table->string('tema')->nullable();
            $table->string('id_koordinator', 36)->nullable();
            $table->json('dimensi');
            $table->timestamps();

            $table->index(['sekolah_id', 'id_kuri']);
        });

        // Sekolahnya ikut kegiatan (tanpa sekolah_id sendiri).
        Schema::create('kokurikuler_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kokurikuler')->constrained('kokurikuler')->cascadeOnDelete();
            $table->uuid('id_kelas');
            $table->timestamps();

            $table->unique(['id_kokurikuler', 'id_kelas']);
        });

        Schema::create('nilai_kokurikuler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('id_kokurikuler')->constrained('kokurikuler');
            $table->uuid('id_siswa');
            $table->uuid('id_kuri');
            $table->json('capaian')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('snapshot_nama')->nullable();
            $table->timestamps();

            $table->unique(['id_kokurikuler', 'id_siswa']);
            $table->index(['id_siswa', 'id_kuri']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_kokurikuler');
        Schema::dropIfExists('kokurikuler_kelas');
        Schema::dropIfExists('kokurikuler');
    }
};
