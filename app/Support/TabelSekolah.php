<?php

namespace App\Support;

/**
 * Semua tabel yang menyimpan data satu sekolah, untuk ekspor dan hapus data
 * sekolah. Urutannya aman untuk menghapus: tabel anak dulu, baru tabel yang
 * ditunjuknya. Tabel baru yang punya kolom sekolah_id wajib ditambahkan di
 * sini (dicek oleh tests/Feature/DataPribadiTest.php).
 */
final class TabelSekolah
{
    /** Tabel dengan kolom sekolah_id, urut aman untuk dihapus. */
    public const DENGAN_SEKOLAH_ID = [
        'push_ortu',
        'notifikasi',
        'tabungan_siswa',
        'pembayaran_rincian',
        'pembayaran_siswa',
        'tagihan_siswa',
        'jenis_tagihan',
        'nilai_kokurikuler',
        'nilai_tp',
        'anggota_ekskul',
        'presensi',
        'pengumuman',
        'penerbitan_rapor',
        'log_akses',
        'log_kunci_rapot',
        'riwayat_kelas',
        'detnilai',
        'rapot',
        'detail_kelas',
        'detail_guru',
        'tujuan_pembelajaran',
        'kokurikuler',
        'ekstrakurikuler',
        'orang_tua',
        'jadwal',
        'mapel',
        'mata_pelajaran',
        'siswa',
        'kelas',
        'guru',
        'tingkat',
        'kurikulum',
        'users',
    ];

    /**
     * Tabel tanpa sekolah_id yang barisnya milik sekolah lewat tabel induk:
     * tabel => [kolom, tabel induk, kunci induk]. Dihapus sebelum induknya.
     */
    public const LEWAT_INDUK = [
        'orang_tua_siswa' => ['id_orang_tua', 'orang_tua', 'id'],
        'kokurikuler_kelas' => ['id_kokurikuler', 'kokurikuler', 'id'],
    ];

    /** Tabel yang tidak ikut ekspor atau hapus: milik pengelola, atau sistem. */
    public const BUKAN_DATA_SEKOLAH = [
        'log_pengelola', 'log_error', 'tagihan', 'sekolah', 'pengelola', 'migrations', 'failed_jobs', 'password_resets',
        'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches',
    ];

    /** Kolom yang tidak pernah diekspor. */
    public const RAHASIA = ['password', 'remember_token', 'token_hash'];

    /** Kolom yang disimpan terenkripsi (APP_KEY) dan didekripsi saat ekspor. */
    public const TERENKRIPSI = [
        'siswa' => ['nik'],
    ];
}
