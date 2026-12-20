<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * NISN dan NIP bukan kunci lagi.
 *
 * Dulu siswa.nisn dan guru.nip adalah primary key yang ditunjuk nilai, rapot,
 * riwayat, kelas dan mapel, jadi satu NISN tidak bisa terdaftar di dua
 * sekolah klien, dan mengubah NISN atau NIP berarti mengubah kunci.
 *
 * - Kolom kunci diganti nama: siswa.nisn jadi siswa.id_siswa dan guru.nip
 *   jadi guru.id_guru. Isinya tetap, jadi ID internal siswa dan guru lama
 *   sama dengan NISN dan NIP lamanya. Siswa dan guru baru mendapat ULID.
 * - Kolom penunjuk ikut diganti nama: nisn jadi id_siswa (detnilai, rapot,
 *   riwayat_kelas, log_kunci_rapot, detail_kelas), kelas.nip jadi
 *   kelas.id_wali, mapel.nip dan detail_guru.nip jadi id_guru, dan
 *   riwayat_kelas.nip_wali jadi riwayat_kelas.id_wali. Foreign key dan index
 *   ikut kolomnya.
 * - Kolom baru siswa.nisn dan guru.nip berisi salinan NISN dan NIP, boleh
 *   kosong, dan unik per sekolah.
 *
 * Tidak ada baris yang dihapus. Data hanya berubah nama kolom, ditambah
 * salinan NISN dan NIP.
 */
return new class extends Migration
{
    /** [tabel, kolom lama, kolom baru] */
    public const GANTI_NAMA = [
        ['siswa', 'nisn', 'id_siswa'],
        ['guru', 'nip', 'id_guru'],
        ['detnilai', 'nisn', 'id_siswa'],
        ['rapot', 'nisn', 'id_siswa'],
        ['riwayat_kelas', 'nisn', 'id_siswa'],
        ['riwayat_kelas', 'nip_wali', 'id_wali'],
        ['log_kunci_rapot', 'nisn', 'id_siswa'],
        ['detail_kelas', 'nisn', 'id_siswa'],
        ['kelas', 'nip', 'id_wali'],
        ['mapel', 'nip', 'id_guru'],
        ['detail_guru', 'nip', 'id_guru'],
    ];

    public function up(): void
    {
        if (Schema::hasColumn('siswa', 'id_siswa')) {
            return;
        }

        foreach (self::GANTI_NAMA as [$tabel, $lama, $baru]) {
            Schema::table($tabel, function (Blueprint $table) use ($lama, $baru) {
                $table->renameColumn($lama, $baru);
            });
        }

        // Salinan NISN dan NIP sebagai data biasa, unik per sekolah.
        foreach ([['siswa', 'nisn', 'id_siswa'], ['guru', 'nip', 'id_guru']] as [$tabel, $kolom, $kunci]) {
            Schema::table($tabel, function (Blueprint $table) use ($kolom) {
                $table->string($kolom, 36)->nullable();
            });
            DB::table($tabel)->update([$kolom => DB::raw($kunci)]);
            Schema::table($tabel, function (Blueprint $table) use ($tabel, $kolom) {
                $table->unique(['sekolah_id', $kolom], $tabel.'_sekolah_id_'.$kolom.'_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('siswa', 'id_siswa')) {
            return;
        }

        // Setelah migration ini, siswa dan guru baru mendapat ULID sebagai
        // kuncinya. Kembali ke NISN/NIP sebagai kunci hanya aman kalau semua
        // kunci masih sama dengan NISN/NIP-nya.
        $berbeda = DB::table('siswa')->whereRaw('id_siswa <> COALESCE(nisn, \'\')')->count()
            + DB::table('guru')->whereRaw('id_guru <> COALESCE(nip, \'\')')->count();
        if ($berbeda > 0) {
            throw new RuntimeException(
                "Rollback dibatalkan: $berbeda siswa atau guru punya ID internal yang berbeda dari NISN/NIP-nya "
                .'(data baru atau NISN/NIP yang sudah diedit). Kembalikan dari backup database kalau perlu. Belum ada yang diubah.'
            );
        }

        foreach ([['siswa', 'nisn'], ['guru', 'nip']] as [$tabel, $kolom]) {
            Schema::table($tabel, function (Blueprint $table) use ($tabel, $kolom) {
                $table->dropUnique($tabel.'_sekolah_id_'.$kolom.'_unique');
            });
            Schema::table($tabel, function (Blueprint $table) use ($kolom) {
                $table->dropColumn($kolom);
            });
        }

        foreach (array_reverse(self::GANTI_NAMA) as [$tabel, $lama, $baru]) {
            Schema::table($tabel, function (Blueprint $table) use ($lama, $baru) {
                $table->renameColumn($baru, $lama);
            });
        }
    }
};
