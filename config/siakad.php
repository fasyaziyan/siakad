<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Domain utama siakad
    |--------------------------------------------------------------------------
    |
    | Setiap sekolah dibuka di subdomainnya sendiri: {slug}.{domain}, misalnya
    | mtsalfajar.siakad.id. Kosongkan kalau siakad hanya dipakai satu sekolah.
    | Sekolah juga bisa punya domain sendiri (kolom sekolah.domain).
    |
    */

    'domain' => env('SIAKAD_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Sekolah bawaan
    |--------------------------------------------------------------------------
    |
    | Slug sekolah yang dibuka kalau alamat yang dipakai bukan subdomain atau
    | domain sekolah mana pun (misalnya alamat server lama sebelum ada
    | subdomain). Kalau kosong dan baru ada satu sekolah, sekolah itu yang
    | dibuka. Kalau kosong dan sudah ada beberapa sekolah, alamat seperti itu
    | membalas 404.
    |
    */

    'sekolah_bawaan' => env('SIAKAD_SEKOLAH_BAWAAN'),

    /*
    |--------------------------------------------------------------------------
    | Cek DNS email guru
    |--------------------------------------------------------------------------
    |
    | Email guru dicek domainnya (harus punya DNS) saat disimpan dari form.
    | Matikan (false) di server tanpa akses DNS keluar.
    |
    */

    'cek_dns_email' => (bool) env('SIAKAD_CEK_DNS_EMAIL', true),

    /*
    |--------------------------------------------------------------------------
    | Alamat halaman pengelola
    |--------------------------------------------------------------------------
    |
    | Halaman pengelola siakad (super admin) ada di /pengelola. Kalau diisi,
    | misalnya admin.siakad.id, /pengelola hanya bisa dibuka di alamat itu
    | (alamat lain membalas 404) dan alamat itu tidak membuka sekolah mana pun.
    | Kosongkan untuk server satu sekolah atau komputer pengembang.
    |
    */

    'host_pengelola' => env('SIAKAD_HOST_PENGELOLA'),

    /*
    |--------------------------------------------------------------------------
    | Slug yang tidak boleh dipakai sekolah
    |--------------------------------------------------------------------------
    |
    | Subdomain yang disimpan untuk keperluan lain.
    |
    */

    'slug_terlarang' => ['www', 'admin', 'pengelola', 'api', 'mail'],

    /*
    |--------------------------------------------------------------------------
    | Lama log akses data disimpan
    |--------------------------------------------------------------------------
    |
    | Log akses data pribadi siswa (tabel log_akses) yang lebih tua dari ini
    | (hari) dihapus `php artisan model:prune`, yang dijadwalkan tiap malam.
    | Paling sedikit 30 hari.
    |
    */

    'log_akses_hari' => (int) env('SIAKAD_LOG_AKSES_HARI', 365),

    /*
    |--------------------------------------------------------------------------
    | Backup harian
    |--------------------------------------------------------------------------
    |
    | `php artisan siakad:backup` (dijadwalkan tiap pukul 02.00) menyimpan
    | salinan database dan ZIP data tiap sekolah aktif di folder ini, satu
    | folder per hari, dan menghapus folder yang lebih tua dari `hari`.
    | mysqldump: path program mysqldump kalau tidak ada di PATH.
    |
    */

    'backup' => [
        'folder' => env('SIAKAD_BACKUP_FOLDER'),
        'hari' => (int) env('SIAKAD_BACKUP_HARI', 14),
        'mysqldump' => env('SIAKAD_MYSQLDUMP', 'mysqldump'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Versi siakad
    |--------------------------------------------------------------------------
    |
    | Tampil di footer dan halaman Catatan Perubahan. Naikkan setiap rilis dan
    | tulis perubahannya di docs/catatan-perubahan.md.
    |
    */

    'versi' => '1.0.0',

];
