<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat kelas: satu baris per siswa per semester (kurikulum), berisi kelas
 * siswa di semester itu. Rapot dibaca lewat tabel ini, bukan lewat kelas
 * siswa sekarang, supaya rapot semester lalu tetap terbuka setelah siswa naik
 * kelas atau kurikulum kelasnya diganti.
 *
 * Kolom label (nama kelas, tingkat, wali, semester) diisi saat semester itu
 * sudah lewat, supaya rapot lama tidak ikut berubah kalau data kelas diedit.
 * Selama semester masih berjalan, label kosong dan diambil dari data sekarang.
 *
 * Tidak memakai foreign key: siswa baru langsung punya riwayat, dan foreign
 * key akan membuat edit NISN atau hapus siswa/kelas yang dulu bisa jadi gagal.
 *
 * Hanya menambah tabel. Data lama tidak diubah; isinya dibuat oleh
 * `php artisan siakad:riwayat --jalankan`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riwayat_kelas')) {
            Schema::create('riwayat_kelas', function (Blueprint $table) {
                $table->id();
                $table->string('nisn', 36);
                $table->string('id_kuri', 36);
                $table->string('id_kelas', 36);
                $table->string('nama_kelas')->nullable();
                $table->string('nama_tingkat')->nullable();
                $table->string('nip_wali', 36)->nullable();
                $table->string('nama_wali')->nullable();
                $table->string('tahun_ajaran')->nullable();
                $table->string('semester')->nullable();
                $table->string('status', 20)->default('aktif');
                $table->string('sumber', 30)->default('input');
                $table->timestamp('dikunci_at')->nullable();
                $table->string('dikunci_oleh')->nullable();
                $table->timestamps();

                $table->unique(['nisn', 'id_kuri'], 'riwayat_kelas_nisn_id_kuri_unique');
                $table->index(['id_kelas', 'id_kuri'], 'riwayat_kelas_id_kelas_id_kuri_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_kelas');
    }
};
