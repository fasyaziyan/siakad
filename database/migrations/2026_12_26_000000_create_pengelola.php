<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengelola siakad (super admin): pemilik produk yang mengurus semua sekolah.
 * Akunnya terpisah dari admin sekolah (tabel users), tidak punya sekolah_id
 * dan login di /pengelola.
 *
 * log_pengelola mencatat semua tindakan pengelola: membuat dan mengubah
 * sekolah, membuat password admin baru, dan masuk sebagai admin sekolah
 * (dengan alasan, kapan mulai dan kapan selesai).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengelola', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('log_pengelola', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengelola_id')->nullable()->constrained('pengelola')->nullOnDelete();
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolah')->nullOnDelete();
            $table->string('aksi', 40);
            // Admin sekolah yang dipakai saat masuk membantu, atau yang passwordnya diganti.
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('alasan')->nullable();
            $table->string('keterangan')->nullable();
            // Tautan masuk sekali pakai: hanya hash-nya yang disimpan.
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('token_berlaku_sampai')->nullable();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['sekolah_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_pengelola');
        Schema::dropIfExists('pengelola');
    }
};
