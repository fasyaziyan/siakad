<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabungan siswa (modul tabungan): setoran dan penarikan yang dicatat
 * bendahara, dengan bukti bernomor. Saldo dihitung dari transaksi yang
 * tidak dibatalkan. Transaksi tidak pernah dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabungan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            // Nomor bukti, urut per sekolah per tahun: TB-2027-00001.
            $table->string('nomor', 30);
            $table->uuid('id_siswa');
            $table->date('tanggal');
            // setor atau tarik
            $table->string('jenis', 10);
            $table->integer('jumlah');
            $table->string('catatan', 255)->nullable();
            $table->string('oleh')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('dibatalkan_oleh')->nullable();
            $table->string('alasan_batal', 150)->nullable();
            $table->timestamps();

            $table->unique(['sekolah_id', 'nomor']);
            $table->index(['sekolah_id', 'id_siswa']);
            $table->index(['sekolah_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tabungan_siswa');
    }
};
