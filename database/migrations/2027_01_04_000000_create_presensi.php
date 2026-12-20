<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Presensi harian (tahap 4): satu baris per siswa per hari, dengan status
 * hadir, sakit, izin atau alpa. Semester (id_kuri) dan kelas diambil dari
 * kelas siswa saat presensi diisi. Rekap sakit, izin dan alpa satu semester
 * ditulis ke rapot, jadi rapor, leger dan dashboard tetap membaca rapot.
 *
 * Tabel ini hanya dipakai sekolah yang menyalakan modul presensi harian.
 * Sekolah lain tetap mengetik angka ketidakhadiran di rapot seperti dulu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->uuid('id_siswa');
            $table->uuid('id_kelas');
            $table->uuid('id_kuri');
            $table->date('tanggal');
            // H hadir, S sakit, I izin, A alpa.
            $table->char('status', 1);
            $table->string('keterangan', 200)->nullable();
            $table->string('oleh')->nullable();
            $table->timestamps();

            $table->unique(['id_siswa', 'tanggal']);
            $table->index(['id_kelas', 'tanggal']);
            $table->index(['id_kuri', 'id_siswa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
