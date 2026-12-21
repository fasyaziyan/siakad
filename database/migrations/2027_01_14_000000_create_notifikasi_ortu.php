<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifikasi orang tua (modul notifikasi): kotak notifikasi di halaman orang
 * tua yang sekaligus menjadi antrean email.
 *
 * - kunci mencegah notifikasi ganda untuk satu kejadian (misalnya rapor satu
 *   kelas satu semester), unik per akun orang tua.
 * - tampil_pada: notifikasi baru tampil dan dikirim setelah waktu ini, supaya
 *   rapor yang langsung dibatalkan atau alpa yang salah klik bisa ditarik
 *   sebelum orang tua melihatnya.
 * - email_status: null (tidak dikirim lewat email), menunggu, terkirim, gagal.
 *
 * orang_tua.email diisi orang tua sendiri dan baru dipakai setelah
 * dikonfirmasi lewat tautan di email (email_terkonfirmasi_pada).
 * orang_tua.notifikasi menyimpan pilihan orang tua (jenis yang ingin
 * diterima dan email nyala atau mati).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orang_tua', function (Blueprint $table) {
            $table->string('email', 150)->nullable();
            $table->timestamp('email_terkonfirmasi_pada')->nullable();
            $table->json('notifikasi')->nullable();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('id_orang_tua')->constrained('orang_tua')->cascadeOnDelete();
            $table->uuid('id_siswa')->nullable();
            $table->string('jenis', 20);
            $table->string('kunci', 150);
            $table->string('judul', 150);
            $table->string('isi', 500);
            // Path di alamat sekolah, misalnya /ortu/anak/.../rapor/...
            $table->string('tautan', 255)->nullable();
            $table->timestamp('tampil_pada');
            $table->timestamp('dibaca_pada')->nullable();
            $table->string('email_status', 10)->nullable();
            $table->unsignedTinyInteger('email_coba')->default(0);
            $table->timestamp('email_pada')->nullable();
            $table->timestamps();

            $table->unique(['id_orang_tua', 'kunci']);
            $table->index(['id_orang_tua', 'tampil_pada']);
            $table->index(['email_status', 'tampil_pada']);
            $table->index(['sekolah_id', 'kunci']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');

        Schema::table('orang_tua', function (Blueprint $table) {
            $table->dropColumn(['email', 'email_terkonfirmasi_pada', 'notifikasi']);
        });
    }
};
