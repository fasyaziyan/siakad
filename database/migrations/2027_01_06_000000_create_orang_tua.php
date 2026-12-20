<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun orang tua (tahap 4, modul ortu). Orang tua login dengan nomor HP
 * (unik per sekolah) dan bisa tertaut ke beberapa anak di sekolah itu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orang_tua', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->string('nama');
            // Nomor HP yang dinormalkan: hanya angka, diawali 08.
            $table->string('telepon', 20);
            $table->string('password');
            $table->boolean('harus_ganti_password')->default(true);
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
            $table->timestamp('terakhir_login_at')->nullable();
            $table->timestamps();

            $table->unique(['sekolah_id', 'telepon']);
        });

        Schema::create('orang_tua_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_orang_tua')->constrained('orang_tua')->cascadeOnDelete();
            $table->uuid('id_siswa');
            $table->timestamps();

            $table->unique(['id_orang_tua', 'id_siswa']);
            $table->index('id_siswa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orang_tua_siswa');
        Schema::dropIfExists('orang_tua');
    }
};
