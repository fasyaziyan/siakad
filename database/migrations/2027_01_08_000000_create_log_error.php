<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan error aplikasi untuk halaman pengelola (pemantauan error tanpa
 * layanan luar). Error yang sama (kelas, file, baris, pesan) di hari yang
 * sama digabung jadi satu baris dengan jumlahnya. Query SQL disimpan tanpa
 * nilai-nilainya, supaya data pribadi tidak ikut tercatat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_error', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolah')->nullOnDelete();
            $table->string('sidik', 64);
            $table->string('kelas');
            $table->text('pesan');
            $table->string('lokasi')->nullable();
            $table->string('alamat')->nullable();
            $table->string('peran', 10)->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->timestamp('pertama_at')->nullable();
            $table->timestamp('terakhir_at')->nullable();
            $table->timestamp('selesai_at')->nullable();

            $table->unique(['sidik']);
            $table->index('terakhir_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_error');
    }
};
