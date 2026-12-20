<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log akses data pribadi (UU PDP): siapa melihat, mengubah, mencetak atau
 * mengunduh data siswa, kapan dan dari alamat IP mana. Hanya mencatat nama
 * kolom yang berubah, bukan isinya. Dibaca admin sekolah di menu Pengaturan →
 * Log Akses Data, dan dihapus otomatis setelah SIAKAD_LOG_AKSES_HARI hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_akses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            // Peran pelaku: user (admin), guru, siswa atau ortu.
            $table->string('peran', 10);
            $table->string('pelaku_id', 40)->nullable();
            $table->string('pelaku_nama')->nullable();
            $table->boolean('dibantu_pengelola')->default(false);
            $table->string('aksi', 30);
            // Data yang diakses: siswa (id_siswa) atau kelas (id_kelas).
            $table->string('subjek_tipe', 20)->nullable();
            $table->string('subjek_id', 40)->nullable();
            $table->string('keterangan')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['sekolah_id', 'created_at']);
            $table->index(['sekolah_id', 'subjek_tipe', 'subjek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_akses');
    }
};
