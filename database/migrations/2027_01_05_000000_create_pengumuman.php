<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengumuman sekolah (tahap 4, modul pengumuman): info libur, ujian,
 * pembagian rapor. Ditujukan ke guru, siswa dan/atau orang tua, untuk semua
 * kelas atau satu kelas, tampil di antara dua tanggal. tanggal_kegiatan
 * diisi kalau pengumuman itu juga agenda (kalender akademik).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->string('judul', 150);
            $table->text('isi');
            $table->boolean('untuk_guru')->default(true);
            $table->boolean('untuk_siswa')->default(true);
            $table->boolean('untuk_ortu')->default(true);
            // Kosong: semua kelas.
            $table->uuid('id_kelas')->nullable();
            $table->date('tampil_mulai');
            $table->date('tampil_sampai')->nullable();
            $table->date('tanggal_kegiatan')->nullable();
            $table->boolean('penting')->default(false);
            $table->string('oleh')->nullable();
            $table->timestamps();

            $table->index(['sekolah_id', 'tampil_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
