<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penerbitan rapor (tahap 3): rapor satu kelas di satu semester baru tampil
 * ke siswa setelah admin menerbitkannya, dengan tanggal rapor.
 *
 * Supaya siswa tidak kehilangan rapor yang sudah bisa dibukanya, semua kelas
 * dan semester yang sudah punya data (riwayat kelas, nilai atau rapot) dicatat
 * terbit, tanpa tanggal. Kelas dan semester baru menunggu diterbitkan admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerbitan_rapor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolah');
            $table->uuid('id_kelas');
            $table->uuid('id_kuri');
            $table->date('tanggal')->nullable();
            $table->string('oleh')->nullable();
            $table->timestamps();

            $table->unique(['sekolah_id', 'id_kelas', 'id_kuri']);
        });

        $sekarang = now();
        $pasangan = collect();
        foreach (['riwayat_kelas', 'detnilai', 'rapot'] as $tabel) {
            DB::table($tabel)->whereNotNull('sekolah_id')->whereNotNull('id_kelas')->whereNotNull('id_kuri')
                ->distinct()->get(['sekolah_id', 'id_kelas', 'id_kuri'])
                ->each(fn ($baris) => $pasangan->put($baris->sekolah_id.'|'.$baris->id_kelas.'|'.$baris->id_kuri, [
                    'sekolah_id' => $baris->sekolah_id,
                    'id_kelas' => $baris->id_kelas,
                    'id_kuri' => $baris->id_kuri,
                    'oleh' => 'Data lama',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]));
        }
        foreach ($pasangan->values()->chunk(500) as $potongan) {
            DB::table('penerbitan_rapor')->insert($potongan->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penerbitan_rapor');
    }
};
