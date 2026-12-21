<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keuangan siswa (modul keuangan): jenis tagihan sekolah (SPP, daftar ulang,
 * seragam), tagihan per siswa, dan pembayaran yang dicatat bendahara dengan
 * kuitansinya. Satu pembayaran bisa melunasi beberapa tagihan sekaligus
 * (pembayaran_rincian), dan satu tagihan bisa dicicil beberapa kali.
 *
 * Pembayaran tidak pernah dihapus: yang salah dicatat dibatalkan dengan
 * alasan, supaya nomor kuitansi tetap urut dan bisa diperiksa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->string('nama', 60);
            // bulanan: diterbitkan per bulan (SPP); sekali: satu kali per penerbitan.
            $table->string('periode', 10)->default('bulanan');
            $table->integer('nominal')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['sekolah_id', 'aktif']);
        });

        Schema::create('tagihan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->uuid('id_siswa');
            $table->foreignId('jenis_tagihan_id')->nullable()->constrained('jenis_tagihan');
            // Kelas siswa saat tagihan diterbitkan.
            $table->uuid('id_kelas')->nullable();
            $table->string('nama', 100);
            // Bulan tagihan (tanggal 1) untuk jenis bulanan.
            $table->date('bulan')->nullable();
            $table->integer('nominal');
            $table->integer('potongan')->default(0);
            $table->string('keterangan_potongan', 150)->nullable();
            // Jumlah pembayaran yang tidak dibatalkan, dihitung ulang setiap ada pembayaran.
            $table->integer('dibayar')->default(0);
            $table->date('jatuh_tempo')->nullable();
            $table->string('oleh')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 150)->nullable();
            $table->timestamps();

            $table->index(['sekolah_id', 'id_siswa']);
            $table->index(['sekolah_id', 'jenis_tagihan_id', 'bulan']);
        });

        Schema::create('pembayaran_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            // Nomor kuitansi, urut per sekolah per tahun: KW-2027-0001.
            $table->string('nomor', 30);
            $table->uuid('id_siswa');
            $table->date('tanggal');
            $table->string('cara', 10);
            $table->integer('total');
            $table->string('catatan', 255)->nullable();
            $table->string('oleh')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('dibatalkan_oleh')->nullable();
            $table->string('alasan_batal', 150)->nullable();
            $table->timestamps();

            $table->unique(['sekolah_id', 'nomor']);
            $table->index(['sekolah_id', 'tanggal']);
            $table->index(['sekolah_id', 'id_siswa']);
        });

        Schema::create('pembayaran_rincian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->foreignId('pembayaran_id')->constrained('pembayaran_siswa');
            $table->foreignId('tagihan_siswa_id')->constrained('tagihan_siswa');
            $table->integer('jumlah');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_rincian');
        Schema::dropIfExists('pembayaran_siswa');
        Schema::dropIfExists('tagihan_siswa');
        Schema::dropIfExists('jenis_tagihan');
    }
};
