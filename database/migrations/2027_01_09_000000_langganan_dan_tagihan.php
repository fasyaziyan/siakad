<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langganan dan tagihan manual (transfer atau QRIS, dikonfirmasi pengelola).
 *
 * - sekolah.langganan_sampai: hari terakhir langganan. Kosong: tanpa batas
 *   (sekolah yang sudah ada tidak berubah). Lewat tanggal itu ada masa
 *   tenggang, lalu sekolah jadi baca saja (App\Support\Langganan).
 * - sekolah.paket: nama paket, teks bebas dari pengelola.
 * - tagihan: tagihan ke sekolah. Tetap ada walaupun data sekolahnya dihapus
 *   (sekolah_id jadi kosong, nama sekolah disalin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sekolah', function (Blueprint $table) {
            $table->date('langganan_sampai')->nullable();
            $table->string('paket', 100)->nullable();
        });

        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->foreignId('sekolah_id')->nullable()->constrained('sekolah')->nullOnDelete();
            $table->string('nama_sekolah');
            $table->string('keterangan');
            $table->unsignedBigInteger('nominal');
            $table->date('periode_mulai')->nullable();
            $table->date('periode_sampai')->nullable();
            $table->date('jatuh_tempo')->nullable();
            // belum, lunas atau batal.
            $table->string('status', 10)->default('belum');
            $table->date('dibayar_pada')->nullable();
            $table->string('cara_bayar', 50)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index(['sekolah_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');

        Schema::table('sekolah', function (Blueprint $table) {
            $table->dropColumn(['langganan_sampai', 'paket']);
        });
    }
};
