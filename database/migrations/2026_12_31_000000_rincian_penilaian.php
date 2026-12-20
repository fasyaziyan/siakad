<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian penilaian (tahap 3): tujuan pembelajaran per mapel per semester,
 * nilai sumatif tiap tujuan pembelajaran, sumatif akhir semester, dan
 * deskripsi capaian di rapor.
 *
 * - tujuan_pembelajaran: dibuat guru untuk satu mapel kelas (id_mapel) di
 *   satu semester (id_kuri).
 * - nilai_tp: nilai satu siswa untuk satu tujuan pembelajaran.
 * - detnilai.nilai_sas: nilai sumatif akhir semester.
 * - detnilai.nilai tetap nilai akhir di rapor. Kalau mapel punya tujuan
 *   pembelajaran, nilai akhir dihitung dari rata-rata nilai_tp dan nilai_sas
 *   dengan bobot sekolah; kalau tidak, guru mengisinya langsung seperti dulu.
 * - detnilai.deskripsi: deskripsi capaian yang ditulis atau diubah guru.
 *   Kosong: dibuat otomatis dari tujuan pembelajaran tertinggi dan
 *   terendah (disalin saat rapot dikunci).
 *
 * Data lama tidak diubah: nilai yang sudah ada tetap jadi nilai akhir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tujuan_pembelajaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            // Mapel yang dihapus (hanya boleh kalau belum punya nilai) membawa
            // tujuan pembelajarannya.
            $table->uuid('id_mapel');
            $table->foreign('id_mapel')->references('id_mapel')->on('mapel')->cascadeOnDelete();
            $table->uuid('id_kuri');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('deskripsi', 500);
            $table->timestamps();

            $table->index(['id_mapel', 'id_kuri']);
        });

        Schema::create('nilai_tp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('id_tp')->constrained('tujuan_pembelajaran')->cascadeOnDelete();
            $table->uuid('id_siswa');
            $table->unsignedTinyInteger('nilai')->nullable();
            $table->timestamps();

            $table->unique(['id_tp', 'id_siswa']);
            $table->index('id_siswa');
        });

        Schema::table('detnilai', function (Blueprint $table) {
            $table->unsignedTinyInteger('nilai_sas')->nullable();
            $table->text('deskripsi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detnilai', function (Blueprint $table) {
            $table->dropColumn(['nilai_sas', 'deskripsi']);
        });

        Schema::dropIfExists('nilai_tp');
        Schema::dropIfExists('tujuan_pembelajaran');
    }
};
