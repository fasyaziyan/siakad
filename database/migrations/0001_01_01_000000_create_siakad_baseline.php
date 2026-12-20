<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema awal siakad (baseline).
 *
 * Menggantikan 30 migration lama (2014 sampai 2022) yang tidak bisa dijalankan
 * di database kosong: kolom email/password siswa ditambah dua kali, dua
 * migration rapot jalan sebelum tabelnya dibuat, dan foreign key
 * detail_guru.nip menunjuk ke kolom yang tidak unik.
 *
 * Isinya adalah hasil akhir migration lama, dengan perbedaan yang mengikuti
 * kode aplikasi:
 * - users tanpa kolom nisn, nip, id_staff (sudah di-drop di 2022_07_02), dan
 *   role nullable karena AdminController tidak pernah mengisinya.
 * - kelas tanpa kolom teks tingkat dan tahun (2022_05_28): kode tidak pernah
 *   mengisinya, dan kolom tingkat menutupi relasi Kelas::tingkat().
 * - rapot.keterangan nullable.
 * - detail_guru tanpa foreign key nip -> mapel.nip.
 *
 * Aman untuk database yang sudah berjalan: setiap tabel hanya dibuat kalau
 * belum ada, jadi di database produksi migration ini tidak mengubah apa pun
 * dan cuma tercatat sebagai sudah jalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['Admin', 'Guru', 'Siswa', 'Staff'])->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->string('level')->nullable();
        });

        $this->create('password_resets', function (Blueprint $table) {
            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        $this->create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        $this->create('guru', function (Blueprint $table) {
            $table->uuid('nip')->primary();
            $table->string('nama_guru');
            $table->string('jenis_kelamin');
            $table->string('tempat_lahir');
            $table->string('tanggal_lahir');
            $table->string('alamat');
            $table->string('telepon');
            $table->string('agama');
            $table->string('pendidikan');
            $table->timestamps();
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('level')->nullable();
            $table->rememberToken();
            $table->string('foto')->nullable();
        });

        $this->create('kurikulum', function (Blueprint $table) {
            $table->uuid('id_kuri')->primary();
            $table->string('tahun_ajaran');
            $table->string('semester');
            $table->timestamps();
        });

        $this->create('tingkat', function (Blueprint $table) {
            $table->uuid('id_tingkat')->primary();
            $table->string('nama_tingkat');
            $table->timestamps();
        });

        $this->create('kelas', function (Blueprint $table) {
            $table->uuid('id_kelas')->primary();
            $table->string('nama_kelas');
            $table->uuid('id_tingkat')->nullable();
            $table->uuid('id_kuri')->nullable();
            $table->timestamps();
            $table->uuid('nip')->nullable();

            $table->foreign('id_tingkat')->references('id_tingkat')->on('tingkat');
            $table->foreign('id_kuri')->references('id_kuri')->on('kurikulum');
            $table->foreign('nip')->references('nip')->on('guru');
        });

        $this->create('mapel', function (Blueprint $table) {
            $table->uuid('id_mapel')->primary();
            $table->string('nama_mapel');
            $table->uuid('nip');
            $table->timestamps();
            $table->uuid('id_kelas')->nullable();

            $table->foreign('nip')->references('nip')->on('guru');
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas');
        });

        $this->create('siswa', function (Blueprint $table) {
            $table->uuid('nisn')->primary();
            $table->string('nama');
            $table->string('jenis_kelamin');
            $table->string('tempat_lahir');
            $table->string('tanggal_lahir');
            $table->string('nama_ayah');
            $table->string('nama_ibu');
            $table->string('alamat');
            $table->string('telepon');
            $table->string('agama');
            $table->uuid('id_kelas');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->string('level')->nullable();
            $table->string('foto')->nullable();
        });

        $this->create('detail_kelas', function (Blueprint $table) {
            $table->uuid('nisn');
            $table->uuid('id_kelas');
            $table->timestamps();

            $table->foreign('nisn')->references('nisn')->on('siswa');
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas');
        });

        $this->create('detail_guru', function (Blueprint $table) {
            $table->uuid('nip');
            $table->uuid('id_mapel');
            $table->timestamps();

            $table->index('nip');
            $table->foreign('id_mapel')->references('id_mapel')->on('mapel');
        });

        $this->create('kkm', function (Blueprint $table) {
            $table->id();
            $table->integer('set_kkm');
            $table->timestamps();
        });

        $this->create('rapot', function (Blueprint $table) {
            $table->increments('id');
            $table->uuid('nisn');
            $table->uuid('id_kuri');
            $table->uuid('id_kelas');
            $table->string('keterangan')->nullable();
            $table->integer('sakit')->nullable();
            $table->integer('izin')->nullable();
            $table->integer('alpa')->nullable();
            $table->timestamps();
            $table->string('n_tik')->nullable();

            $table->foreign('nisn')->references('nisn')->on('siswa');
            $table->foreign('id_kuri')->references('id_kuri')->on('kurikulum');
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas');
        });

        $this->create('detnilai', function (Blueprint $table) {
            $table->increments('id');
            $table->uuid('nisn');
            $table->uuid('id_kelas');
            $table->uuid('id_kuri');
            $table->uuid('id_mapel')->nullable();
            $table->integer('nilai')->nullable();
            $table->timestamps();

            $table->foreign('nisn')->references('nisn')->on('siswa');
            $table->foreign('id_kuri')->references('id_kuri')->on('kurikulum');
            $table->foreign('id_kelas')->references('id_kelas')->on('kelas');
            $table->foreign('id_mapel')->references('id_mapel')->on('mapel')->nullOnDelete();
        });

        $this->create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('keterangan')->nullable();
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->string('status');
            $table->timestamps();
        });
    }

    /**
     * Sengaja tidak menghapus apa pun. Di database produksi tabel-tabel ini
     * sudah ada sebelum baseline, jadi `migrate:rollback` tidak boleh
     * menghapusnya. Untuk mulai dari nol di lokal, pakai `migrate:fresh`.
     */
    public function down(): void
    {
        //
    }

    private function create(string $table, Closure $callback): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $callback);
        }
    }
};
