<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuat skema database siakad untuk tes (SQLite in-memory).
 *
 * Kenapa tidak pakai migration: `php artisan migrate` di database kosong
 * gagal (lihat PR #1), karena migration 2021_12_08 menambah kolom
 * email/password ke tabel siswa dua kali, dan dua migration rapot (Des 2021)
 * jalan sebelum tabel rapot dibuat (2022). Jadi skema di sini adalah hasil
 * akhir semua migration, ditulis ulang supaya bisa dibuat dari nol.
 *
 * Bedanya dengan hasil akhir migration (disengaja, mengikuti kode aplikasi):
 * - users.role dibuat nullable, karena AdminController@store tidak mengisi kolom itu.
 * - kelas tidak punya kolom teks `tingkat` dan `tahun` (migration 2022_05_28),
 *   karena kode tidak pernah mengisinya dan kolom `tingkat` menutupi relasi
 *   Kelas::tingkat().
 * - Tanpa foreign key, supaya data tes bisa dibuat dalam urutan bebas.
 *
 * Kalau migration nanti sudah diperbaiki, trait ini bisa diganti RefreshDatabase.
 */
trait BuildsSiakadSchema
{
    protected function buildSiakadSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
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

        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Schema::create('guru', function (Blueprint $table) {
            $table->string('nip')->primary();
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

        Schema::create('kurikulum', function (Blueprint $table) {
            $table->string('id_kuri')->primary();
            $table->string('tahun_ajaran');
            $table->string('semester');
            $table->timestamps();
        });

        Schema::create('tingkat', function (Blueprint $table) {
            $table->string('id_tingkat')->primary();
            $table->string('nama_tingkat');
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->string('id_kelas')->primary();
            $table->string('nama_kelas');
            $table->string('id_tingkat')->nullable();
            $table->string('id_kuri')->nullable();
            $table->timestamps();
            $table->string('nip')->nullable();
        });

        Schema::create('mapel', function (Blueprint $table) {
            $table->string('id_mapel')->primary();
            $table->string('nama_mapel');
            $table->string('nip');
            $table->timestamps();
            $table->string('id_kelas')->nullable();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->string('nisn')->primary();
            $table->string('nama');
            $table->string('jenis_kelamin');
            $table->string('tempat_lahir');
            $table->string('tanggal_lahir');
            $table->string('nama_ayah');
            $table->string('nama_ibu');
            $table->string('alamat');
            $table->string('telepon');
            $table->string('agama');
            $table->string('id_kelas');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->string('level')->nullable();
            $table->string('foto')->nullable();
        });

        Schema::create('detail_kelas', function (Blueprint $table) {
            $table->string('nisn');
            $table->string('id_kelas');
            $table->timestamps();
        });

        Schema::create('detail_guru', function (Blueprint $table) {
            $table->string('nip');
            $table->string('id_mapel');
            $table->timestamps();
        });

        Schema::create('kkm', function (Blueprint $table) {
            $table->id();
            $table->integer('set_kkm');
            $table->timestamps();
        });

        Schema::create('rapot', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nisn');
            $table->string('id_kuri');
            $table->string('id_kelas');
            $table->string('keterangan')->nullable();
            $table->integer('sakit')->nullable();
            $table->integer('izin')->nullable();
            $table->integer('alpa')->nullable();
            $table->string('n_tik')->nullable();
            $table->timestamps();
        });

        Schema::create('detnilai', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nisn');
            $table->string('id_kelas');
            $table->string('id_kuri');
            $table->string('id_mapel')->nullable();
            $table->integer('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('keterangan')->nullable();
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->string('status');
            $table->timestamps();
        });
    }
}
