<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifikasi HP orang tua (web push). Satu baris per HP atau browser yang
 * menyalakan notifikasi: alamat push dari browser dan dua kuncinya.
 * notifikasi.push_status: null (tidak dikirim ke HP), menunggu, terkirim,
 * gagal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_ortu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('id_orang_tua')->constrained('orang_tua')->cascadeOnDelete();
            $table->text('endpoint');
            // sha256 endpoint, karena endpoint terlalu panjang untuk indeks unik.
            $table->string('endpoint_hash', 64)->unique();
            $table->string('p256dh', 255);
            $table->string('auth', 255);
            $table->string('perangkat', 150)->nullable();
            $table->timestamp('terakhir_dipakai_at')->nullable();
            $table->timestamps();

            $table->index('id_orang_tua');
        });

        Schema::table('notifikasi', function (Blueprint $table) {
            $table->string('push_status', 10)->nullable();
            $table->unsignedTinyInteger('push_coba')->default(0);
            $table->timestamp('push_pada')->nullable();
            $table->index(['push_status', 'tampil_pada']);
        });
    }

    public function down(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            $table->dropIndex(['push_status', 'tampil_pada']);
            $table->dropColumn(['push_status', 'push_coba', 'push_pada']);
        });

        Schema::dropIfExists('push_ortu');
    }
};
