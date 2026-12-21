<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Zona waktu tiap sekolah (WIB, WITA atau WIT). Dipakai untuk menentukan
 * "hari ini" di sekolah itu: tanggal presensi, langganan, pengumuman, jadwal
 * input nilai dan waktu yang ditampilkan. Waktu di database tetap UTC.
 * Sekolah yang sudah ada memakai WIB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sekolah', function (Blueprint $table) {
            $table->string('zona_waktu', 40)->default('Asia/Jakarta');
        });
    }

    public function down(): void
    {
        Schema::table('sekolah', function (Blueprint $table) {
            $table->dropColumn('zona_waktu');
        });
    }
};
