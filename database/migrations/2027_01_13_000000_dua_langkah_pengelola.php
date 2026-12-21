<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi dua langkah untuk akun pengelola: kunci rahasia authenticator
 * (terenkripsi dengan APP_KEY), kapan diaktifkan, dan langkah waktu kode
 * terakhir yang dipakai supaya satu kode tidak bisa dipakai dua kali.
 * Pengelola yang sudah ada diminta mengaktifkannya saat login berikutnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengelola', function (Blueprint $table) {
            $table->text('dua_langkah_rahasia')->nullable();
            $table->timestamp('dua_langkah_aktif_at')->nullable();
            $table->unsignedBigInteger('dua_langkah_terakhir')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengelola', function (Blueprint $table) {
            $table->dropColumn(['dua_langkah_rahasia', 'dua_langkah_aktif_at', 'dua_langkah_terakhir']);
        });
    }
};
