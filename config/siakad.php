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
    | Zona waktu bawaan
    |--------------------------------------------------------------------------
    |
    | Aplikasi dan database tetap memakai UTC. Tanggal "hari ini" dan waktu
    | yang ditampilkan memakai zona waktu sekolah yang dibuka (Pengaturan >
    | Identitas Sekolah). Zona ini dipakai kalau tidak ada sekolah yang
    | dibuka (halaman pengelola, perintah terjadwal seperti backup) dan
    | untuk sekolah baru.
    |
    */

    'zona_waktu' => env('SIAKAD_ZONA_WAKTU', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Foto profil siswa dan guru
    |--------------------------------------------------------------------------
    |
    | Folder foto di luar public (bawaan storage/app/foto), dibuka hanya lewat
    | route foto.siswa dan foto.guru yang mengecek login. Lihat
    | App\Support\FotoProfil dan `php artisan siakad:pindah-foto`.
    |
    */

    'foto' => [
        'folder' => env('SIAKAD_FOTO_FOLDER'),
    ],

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
    | Kosongkan untuk server satu sekolah atau komputer pengembang. Selama
    | kosong dan SIAKAD_DOMAIN diisi, /pengelola tetap ditolak di alamat
    | sekolah (lihat AreaPengelola).
    |
    */

    'host_pengelola' => env('SIAKAD_HOST_PENGELOLA'),

    /*
    |--------------------------------------------------------------------------
    | Batas percobaan login
    |--------------------------------------------------------------------------
    |
    | Selain 5 percobaan salah per menit untuk tiap akun, satu alamat IP
    | dibatasi sekian percobaan salah per 10 menit (paling sedikit 10). Lab
    | komputer sekolah biasanya keluar lewat satu IP, jadi naikkan kalau
    | siswa satu sekolah sering tertahan bersamaan.
    |
    */

    'login' => [
        'batas_ip' => (int) env('SIAKAD_LOGIN_BATAS_IP', 50),
    ],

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
    | Lama log pengelola disimpan
    |--------------------------------------------------------------------------
    |
    | Catatan tindakan pengelola (tabel log_pengelola: masuk sebagai admin,
    | ekspor, hapus data, tagihan) yang lebih tua dari ini (hari) dihapus
    | `php artisan model:prune` tiap malam. Bawaan 2 tahun, paling sedikit
    | 365 hari. Angkanya tampil di kebijakan privasi.
    |
    */

    'log_pengelola_hari' => (int) env('SIAKAD_LOG_PENGELOLA_HARI', 730),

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
    | Salinan di luar server: kalau disk `backup_luar` (config/filesystems.php,
    | SIAKAD_BACKUP_S3_*) diisi, folder hari ini dienkripsi dengan `kunci`
    | lalu diunggah ke sana, dan disimpan `luar_hari` hari.
    |
    */

    'backup' => [
        'folder' => env('SIAKAD_BACKUP_FOLDER'),
        'hari' => (int) env('SIAKAD_BACKUP_HARI', 14),
        'mysqldump' => env('SIAKAD_MYSQLDUMP', 'mysqldump'),
        'kunci' => env('SIAKAD_BACKUP_KUNCI'),
        'luar_hari' => (int) env('SIAKAD_BACKUP_LUAR_HARI', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Versi siakad
    |--------------------------------------------------------------------------
    |
    | Tampil di footer dan halaman Catatan Perubahan. Naikkan setiap rilis dan
    | tulis perubahannya di resources/catatan-perubahan.md.
    |
    */

    'versi' => '1.5.0',

    /*
    |--------------------------------------------------------------------------
    | Langganan
    |--------------------------------------------------------------------------
    |
    | Lewat sekolah.langganan_sampai ada masa tenggang (hari), lalu sekolah
    | jadi baca saja. Admin sekolah melihat peringatan mulai `peringatan_hari`
    | sebelum langganan habis.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Halaman produk
    |--------------------------------------------------------------------------
    |
    | Halaman penjelasan siakad untuk calon sekolah, di alamat `host` (boleh
    | beberapa, dipisah koma, misalnya "siakad.id,www.siakad.id"). Alamat itu
    | tidak membuka sekolah mana pun. Kosongkan kalau belum dipakai.
    | whatsapp: nomor untuk tombol Hubungi (misalnya 6281234567890).
    |
    */

    'produk' => [
        'host' => env('SIAKAD_HOST_PRODUK'),
        'nama' => env('SIAKAD_PRODUK_NAMA', 'Siakad'),
        'whatsapp' => preg_replace('/\D/', '', (string) env('SIAKAD_PRODUK_WHATSAPP', '')),
        'email' => env('SIAKAD_PRODUK_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sekolah demo
    |--------------------------------------------------------------------------
    |
    | `php artisan siakad:demo` membuat sekolah demo dengan data contoh di
    | {slug}.SIAKAD_DOMAIN. Kalau `aktif`, sekolah demo direset tiap malam
    | pukul 03.00 dengan password yang sama (`password`) untuk semua akun.
    |
    */

    'demo' => [
        'aktif' => (bool) env('SIAKAD_DEMO', false),
        'slug' => env('SIAKAD_DEMO_SLUG', 'demo'),
        'password' => env('SIAKAD_DEMO_PASSWORD'),
    ],

    'langganan' => [
        'tenggang_hari' => (int) env('SIAKAD_LANGGANAN_TENGGANG', 14),
        'peringatan_hari' => (int) env('SIAKAD_LANGGANAN_PERINGATAN', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kebijakan privasi
    |--------------------------------------------------------------------------
    |
    | Halaman /privasi dari resources/privasi.md. Teksnya templat: periksa
    | dulu (sebaiknya dengan ahli hukum) lewat pratinjau di
    | /pengelola/privasi, ubah resources/privasi.md kalau perlu, lalu isi
    | SIAKAD_PRIVASI_TERBIT=true dan tanggalnya. Penyedia dan kontak diambil
    | dari SIAKAD_PENAGIH_* dan SIAKAD_PRODUK_EMAIL.
    |
    | hosting: penyedia server, database dan penyimpanan cadangan, sama
    | dengan yang tertulis di perjanjian pemrosesan data dengan sekolah.
    | log_server_hari: lama log nginx, PHP dan SSH di server, yang diatur
    | lewat logrotate (docs/deploy.md). Angka ini hanya ditampilkan.
    |
    */

    'privasi' => [
        'terbit' => (bool) env('SIAKAD_PRIVASI_TERBIT', false),
        'tanggal' => env('SIAKAD_PRIVASI_TANGGAL'),
        'hosting' => env('SIAKAD_PRIVASI_HOSTING', 'PT Biznet Gio Nusantara'),
        'log_server_hari' => (int) env('SIAKAD_LOG_SERVER_HARI', 14),
    ],

    /*
    |--------------------------------------------------------------------------
    | Penerima pembayaran
    |--------------------------------------------------------------------------
    |
    | Tampil di halaman Langganan sekolah dan cetakan tagihan. rekening boleh
    | beberapa baris (pakai \n), misalnya nama bank, nomor rekening dan atas
    | nama, atau keterangan QRIS.
    |
    */

    'penagih' => [
        'nama' => env('SIAKAD_PENAGIH_NAMA'),
        'alamat' => env('SIAKAD_PENAGIH_ALAMAT'),
        'kontak' => env('SIAKAD_PENAGIH_KONTAK'),
        'rekening' => str_replace('\\n', "\n", (string) env('SIAKAD_PENAGIH_REKENING', '')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifikasi orang tua
    |--------------------------------------------------------------------------
    |
    | Modul notifikasi (Pengaturan > Modul) memberi tahu orang tua saat rapor
    | terbit, anaknya alpa, dan tagihan mendekati atau lewat jatuh tempo.
    | Notifikasi selalu tampil di halaman orang tua. Email baru dikirim kalau
    | email=true dan MAIL_* sudah diisi (SMTP sekolah atau penyedia email
    | pilihan sekolah), ke orang tua yang sudah mengonfirmasi emailnya.
    | Dikirim oleh perintah terjadwal siakad:kirim-notifikasi tiap menit,
    | tanpa queue worker (docs/notifikasi-ortu.md).
    |
    | jam_pengingat: jam pengingat tagihan harian di zona waktu sekolah.
    | tunda_menit: jeda sebelum notifikasi rapor dan alpa tampil, supaya
    | penerbitan yang dibatalkan atau alpa yang salah klik bisa ditarik.
    | push: notifikasi HP lewat web push (gratis, lewat layanan push bawaan
    | browser), nyala kalau kunci VAPID diisi. Orang tua menyalakannya di
    | halaman Notifikasi; di iPhone siakad harus ditambahkan ke Layar Utama
    | dulu.
    | email_per_menit: batas email per menit untuk semua sekolah (batas
    | harian SMTP biasanya beberapa ratus).
    |
    */

    'notifikasi' => [
        'email' => (bool) env('SIAKAD_NOTIFIKASI_EMAIL', false),
        'tunda_menit' => (int) env('SIAKAD_NOTIFIKASI_TUNDA_MENIT', 15),
        'email_per_menit' => (int) env('SIAKAD_NOTIFIKASI_EMAIL_PER_MENIT', 20),
        'simpan_hari' => (int) env('SIAKAD_NOTIFIKASI_SIMPAN_HARI', 180),
        // Jam pengingat tagihan harian, menurut zona waktu tiap sekolah.
        'jam_pengingat' => (int) env('SIAKAD_NOTIFIKASI_JAM', 7),
        // Notifikasi HP (web push). Kunci VAPID dibuat dengan
        // php artisan siakad:push-kunci; kosong berarti notifikasi HP mati.
        'push' => [
            'publik' => env('SIAKAD_PUSH_PUBLIK'),
            'rahasia' => env('SIAKAD_PUSH_RAHASIA'),
            'kontak' => env('SIAKAD_PUSH_KONTAK', env('SIAKAD_PRODUK_EMAIL') ? 'mailto:'.env('SIAKAD_PRODUK_EMAIL') : env('APP_URL')),
            'per_menit' => (int) env('SIAKAD_PUSH_PER_MENIT', 200),
        ],
    ],

];
