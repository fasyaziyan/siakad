# Notifikasi orang tua

Modul **Notifikasi orang tua** (Pengaturan → Modul). Butuh modul **Akun orang tua**: tanpa itu modul ini tidak berlaku.

Orang tua diberi tahu kejadian penting tentang anaknya. Notifikasi selalu tampil di halaman orang tua (lonceng di atas dan menu **Notifikasi**), dan bisa juga muncul di HP orang tua (web push) dan dikirim ke email. Semuanya gratis: tidak ada penyedia berbayar yang wajib dipakai. Notifikasi WhatsApp resmi berbayar per pesan, jadi belum ada di sini; untuk tagihan ada tombol pengingat yang membuka WhatsApp milik petugas (lihat `docs/keuangan-siswa.md`).

## Yang memicu notifikasi

| Jenis | Kapan | Isi |
| --- | --- | --- |
| Rapor terbit | Admin menerbitkan rapor satu kelas (Penerbitan Rapor) | Rapor anak semester itu sudah bisa dibuka, dengan tautan ke rapornya |
| Alpa | Presensi harian anak disimpan dengan status A (modul presensi) | Anak tercatat tidak hadir tanpa keterangan pada hari itu, dan saran menghubungi wali kelas kalau keliru |
| Tagihan | Tiap hari pukul 07.00 waktu sekolah (modul keuangan) | Satu notifikasi per anak berisi tagihan yang baru terbit, mulai berlaku bulan ini, jatuh tempo 3 hari lagi atau hari ini, atau lewat jatuh tempo 1, 7, 14 atau 30 hari, dengan sisanya. Totalnya mencakup semua tagihan anak itu yang sudah berlaku (bulannya sudah tiba) dan belum lunas, termasuk tunggakan lama yang hari itu tidak disebut |
| Pengumuman | Admin menulis pengumuman dengan sasaran orang tua (modul pengumuman) | Judul dan awal isi pengumuman, dengan tautan ke pengumumannya. Satu notifikasi per akun, juga kalau anaknya beberapa |

Notifikasi rapor baru tampil dan dikirim **15 menit** setelah diterbitkan (`SIAKAD_NOTIFIKASI_TUNDA_MENIT`). Kalau penerbitan dibatalkan dalam jeda itu, notifikasinya ditarik dan orang tua tidak pernah melihatnya. Menerbitkan ulang kelas yang sama (misalnya mengganti tanggal rapor) tidak mengirim notifikasi kedua.

Notifikasi alpa juga memakai jeda yang sama. Kalau guru mengubah alpa menjadi hadir, sakit atau izin, atau menghapus presensi hari itu, dalam jeda itu, notifikasinya ditarik. Setelah tampil, notifikasi tidak ditarik lagi; orang tua bisa melihat presensi terbaru di halaman anak. Presensi yang diisi belakangan untuk tanggal sebelum kemarin tidak dikabarkan, supaya orang tua tidak menerima kabar alpa minggu lalu.

Notifikasi pengumuman juga memakai jeda itu; pengumuman yang mulai tampil di hari lain muncul pukul `SIAKAD_NOTIFIKASI_JAM` pada hari itu. Pengumuman yang diubah sebelum notifikasinya tampil memakai isi terbaru. Setelah tampil, perubahan isi tidak dikirim lagi; kalau kelas, sasaran atau tanggal mulainya berubah, hanya orang tua yang baru dituju yang diberi tahu. Menghapus pengumuman menghapus notifikasinya.

Pengingat tagihan dibuat oleh `php artisan siakad:pengingat-tagihan`, terjadwal tiap jam. Tiap sekolah diproses sekali sehari pada jam `SIAKAD_NOTIFIKASI_JAM` (bawaan 7) menurut zona waktu sekolah itu, jadi sekolah WITA dan WIT juga menerimanya pukul 07.00 waktu setempat. Tagihan lunas atau dibatalkan tidak diingatkan, dan tagihan tanpa jatuh tempo hanya diberitahukan saat terbit atau saat bulannya tiba. SPP yang diterbitkan untuk beberapa bulan sekaligus diberitahukan per bulan, pada tanggal 1. Untuk menjalankan sekarang (misalnya mencoba): `php artisan siakad:pengingat-tagihan --sekarang --sekolah=slug`. Menjalankan ulang di hari yang sama tidak mengirim dua kali.

Untuk rapor, anak yang sudah lulus atau keluar tetap diberi tahu selama masa akses rapornya (lihat `docs/rapor.md`). Akun orang tua yang nonaktif tidak menerima notifikasi.

## Halaman orang tua

**Notifikasi** (`/ortu/notifikasi`):

- Daftar 50 notifikasi terbaru. Yang belum dibaca ditandai **Baru**; menekan satu notifikasi menandainya dibaca dan membuka halamannya (misalnya rapor). Ada tombol **Tandai semua dibaca**.
- **Pengaturan:** jenis notifikasi yang ingin diterima (bawaannya semua), email, dan **Kirim juga ke email**.

Email diisi orang tua sendiri. Setelah disimpan, siakad mengirim **tautan konfirmasi** yang berlaku 3 hari ke email itu, dan notifikasi baru dikirim ke sana setelah tautannya ditekan. Ini mencegah kabar tentang anak terkirim ke alamat yang salah ketik. Mengganti email berarti konfirmasi lagi. Tautan konfirmasi bisa dibuka tanpa login, karena ditandatangani aplikasi.

## Notifikasi HP (web push)

Notifikasi muncul di HP seperti notifikasi aplikasi, lewat layanan push bawaan browser (Google untuk Chrome di Android, Apple untuk iPhone, Mozilla untuk Firefox). Gratis dan tanpa akun di layanan mana pun; siakad hanya perlu sepasang kunci VAPID buatan sendiri.

1. Buat kunci sekali: `php artisan siakad:push-kunci`, lalu salin dua barisnya ke `.env`:

   ```env
   SIAKAD_PUSH_PUBLIK=...
   SIAKAD_PUSH_RAHASIA=...
   SIAKAD_PUSH_KONTAK=mailto:email-penyedia@domain
   ```

   `SIAKAD_PUSH_KONTAK` wajib `mailto:` atau `https://`; layanan push memakainya untuk menghubungi pengirim kalau ada masalah. Jangan ganti kuncinya setelah dipakai: semua HP harus menyalakan notifikasi lagi.
2. `php artisan config:cache`. Situs harus HTTPS (browser menolak push di http, kecuali localhost).
3. Pasang ekstensi PHP `gmp` (Ubuntu: `apt install php8.4-gmp`, lalu restart php-fpm). Tanpa itu tetap jalan, tapi enkripsi tiap notifikasi jauh lebih lambat.

Orang tua menyalakannya sendiri di halaman **Notifikasi** dengan tombol **Nyalakan di HP ini**, lalu mengizinkan notifikasi di browser. Satu akun bisa di beberapa HP; **Matikan di semua HP** mencabut semuanya (misalnya HP hilang). Kalau satu HP dipakai bergantian, notifikasinya ikut akun yang terakhir menyalakan.

- **Android:** langsung dari Chrome. Siakad juga bisa dipasang ke layar utama (menu Chrome → Tambahkan ke layar utama).
- **iPhone dan iPad (iOS 16.4 ke atas):** web push hanya jalan dari aplikasi web di Layar Utama. Buka siakad di Safari, tekan **Bagikan → Tambah ke Layar Utama**, buka siakad dari ikon itu, login, lalu nyalakan notifikasi. Halaman Notifikasi menampilkan petunjuk ini kalau dibuka dari Safari biasa.

Notifikasi HP dikirim oleh perintah terjadwal yang sama dengan email (`siakad:kirim-notifikasi`, tiap menit), paling banyak `SIAKAD_PUSH_PER_MENIT` (200) notifikasi per menit. HP yang langganannya sudah tidak berlaku (izin dicabut, browser dihapus) otomatis dihapus. Kiriman yang gagal dicoba sampai 3 kali.

Menekan notifikasi membuka halamannya di siakad (dan menandainya dibaca). File pendukung: `public/sw-ortu.js` (service worker, hanya menampilkan notifikasi dan tidak menyimpan cache), `/ortu/manifest.webmanifest`, dan ikon `public/images/ikon-192.png` dan `ikon-512.png`.

## Email

Email hanya dikirim kalau server menyalakannya. Tanpa itu, notifikasi tetap tampil di halaman orang tua dan isian email tidak muncul.

```env
SIAKAD_NOTIFIKASI_EMAIL=true
SIAKAD_NOTIFIKASI_EMAIL_PER_MENIT=20

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...
MAIL_FROM_NAME="Siakad"
```

`MAIL_*` diisi dengan akun email yang dipilih sekolah atau penyedia siakad: SMTP email sekolah, Gmail atau Google Workspace dengan sandi aplikasi, atau layanan email transaksional. Perhatikan batas harian akun itu (Gmail pribadi sekitar 500 email sehari) dan atur `SIAKAD_NOTIFIKASI_EMAIL_PER_MENIT` di bawahnya. Pengirim sebaiknya memakai domain sendiri dengan SPF dan DKIM supaya tidak masuk spam.

Email dikirim oleh `php artisan siakad:kirim-notifikasi`, terjadwal **tiap menit** lewat scheduler yang sudah ada (`schedule:run` di cron, lihat `docs/deploy.md`). Tidak perlu queue worker. Setiap menit paling banyak `SIAKAD_NOTIFIKASI_EMAIL_PER_MENIT` email untuk semua sekolah. Email yang gagal dicoba lagi menit berikutnya, sampai 3 kali, lalu ditandai gagal (tercatat juga di menu Error pengelola). Jumlah yang gagal dalam 7 hari terakhir tampil di Pengaturan → Modul.

Isi email: judul, kabarnya (untuk tagihan: nama tagihan, sisa dan jatuh tempo), tombol ke halaman siakad, dan tautan ke pengaturan notifikasi. Nilai rapor tidak pernah ditulis di email.

## Data

- `notifikasi`: satu baris per akun orang tua per kejadian (unik per `id_orang_tua` + `kunci`), sekaligus antrean email (`email_status`) dan HP (`push_status`): kosong, menunggu, terkirim, gagal.
- `push_ortu`: HP atau browser yang menyalakan notifikasi (alamat push dan kuncinya dari browser). `tampil_pada` menunda notifikasi yang masih bisa dibatalkan.
- `orang_tua.email`, `orang_tua.email_terkonfirmasi_pada`, `orang_tua.notifikasi` (pilihan jenis dan email).
- Notifikasi yang lebih tua dari 180 hari dihapus tiap malam (`SIAKAD_NOTIFIKASI_SIMPAN_HARI`).

## Deploy

Migration: `2027_01_14_000000_create_notifikasi_ortu` (tabel baru dan tiga kolom baru di `orang_tua`) dan `2027_01_15_000000_create_push_ortu` (tabel `push_ortu` dan kolom push di `notifikasi`). Tidak mengubah data lama. Ada paket Composer baru (`minishlink/web-push`), jadi jalankan `composer install --no-dev` setelah `git pull`.

1. Backup database.
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Pastikan cron scheduler sudah jalan (`* * * * * php artisan schedule:run`). Email dikirim tiap menit dan pengingat tagihan dicek tiap jam lewat scheduler itu.
4. Kalau mau notifikasi HP: ikuti langkah di bagian Notifikasi HP di atas.
5. Kalau mau email: isi `MAIL_*` dan `SIAKAD_NOTIFIKASI_EMAIL=true` di `.env`, lalu `php artisan config:cache`. Coba dulu dengan satu akun orang tua milik sendiri.
6. Nyalakan **Notifikasi orang tua** di Pengaturan → Modul sekolah yang mau memakainya.

Rollback: matikan modul, lalu `php artisan migrate:rollback --step=1` untuk notifikasi HP saja, atau `--step=2` untuk semuanya.
