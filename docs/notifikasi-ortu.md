# Notifikasi orang tua

Modul **Notifikasi orang tua** (Pengaturan → Modul). Butuh modul **Akun orang tua**: tanpa itu modul ini tidak berlaku.

Orang tua diberi tahu kejadian penting tentang anaknya. Notifikasi selalu tampil di halaman orang tua (lonceng di atas dan menu **Notifikasi**), dan bisa juga dikirim ke email orang tua. Semuanya gratis: tidak ada penyedia berbayar yang wajib dipakai.

## Yang memicu notifikasi

| Jenis | Kapan | Isi |
| --- | --- | --- |
| Rapor terbit | Admin menerbitkan rapor satu kelas (Penerbitan Rapor) | Rapor anak semester itu sudah bisa dibuka, dengan tautan ke rapornya |
| Alpa | Presensi harian anak disimpan dengan status A (modul presensi) | Anak tercatat tidak hadir tanpa keterangan pada hari itu, dan saran menghubungi wali kelas kalau keliru |
| Tagihan | Tiap hari pukul 07.00 waktu sekolah (modul keuangan) | Satu notifikasi per anak berisi tagihan yang baru terbit, mulai berlaku bulan ini, jatuh tempo 3 hari lagi atau hari ini, atau lewat jatuh tempo 1, 7, 14 atau 30 hari, dengan sisa dan totalnya |

Notifikasi rapor baru tampil dan dikirim **15 menit** setelah diterbitkan (`SIAKAD_NOTIFIKASI_TUNDA_MENIT`). Kalau penerbitan dibatalkan dalam jeda itu, notifikasinya ditarik dan orang tua tidak pernah melihatnya. Menerbitkan ulang kelas yang sama (misalnya mengganti tanggal rapor) tidak mengirim notifikasi kedua.

Notifikasi alpa juga memakai jeda yang sama. Kalau guru mengubah alpa menjadi hadir, sakit atau izin, atau menghapus presensi hari itu, dalam jeda itu, notifikasinya ditarik. Setelah tampil, notifikasi tidak ditarik lagi; orang tua bisa melihat presensi terbaru di halaman anak. Presensi yang diisi belakangan untuk tanggal sebelum kemarin tidak dikabarkan, supaya orang tua tidak menerima kabar alpa minggu lalu.

Pengingat tagihan dibuat oleh `php artisan siakad:pengingat-tagihan`, terjadwal tiap jam. Tiap sekolah diproses sekali sehari pada jam `SIAKAD_NOTIFIKASI_JAM` (bawaan 7) menurut zona waktu sekolah itu, jadi sekolah WITA dan WIT juga menerimanya pukul 07.00 waktu setempat. Tagihan lunas atau dibatalkan tidak diingatkan, dan tagihan tanpa jatuh tempo hanya diberitahukan saat terbit atau saat bulannya tiba. SPP yang diterbitkan untuk beberapa bulan sekaligus diberitahukan per bulan, pada tanggal 1. Untuk menjalankan sekarang (misalnya mencoba): `php artisan siakad:pengingat-tagihan --sekarang --sekolah=slug`. Menjalankan ulang di hari yang sama tidak mengirim dua kali.

Untuk rapor, anak yang sudah lulus atau keluar tetap diberi tahu selama masa akses rapornya (lihat `docs/rapor.md`). Akun orang tua yang nonaktif tidak menerima notifikasi.

## Halaman orang tua

**Notifikasi** (`/ortu/notifikasi`):

- Daftar 50 notifikasi terbaru. Yang belum dibaca ditandai **Baru**; menekan satu notifikasi menandainya dibaca dan membuka halamannya (misalnya rapor). Ada tombol **Tandai semua dibaca**.
- **Pengaturan:** jenis notifikasi yang ingin diterima (bawaannya semua), email, dan **Kirim juga ke email**.

Email diisi orang tua sendiri. Setelah disimpan, siakad mengirim **tautan konfirmasi** yang berlaku 3 hari ke email itu, dan notifikasi baru dikirim ke sana setelah tautannya ditekan. Ini mencegah kabar tentang anak terkirim ke alamat yang salah ketik. Mengganti email berarti konfirmasi lagi. Tautan konfirmasi bisa dibuka tanpa login, karena ditandatangani aplikasi.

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

- `notifikasi`: satu baris per akun orang tua per kejadian (unik per `id_orang_tua` + `kunci`), sekaligus antrean email (`email_status`: kosong, menunggu, terkirim, gagal). `tampil_pada` menunda notifikasi yang masih bisa dibatalkan.
- `orang_tua.email`, `orang_tua.email_terkonfirmasi_pada`, `orang_tua.notifikasi` (pilihan jenis dan email).
- Notifikasi yang lebih tua dari 180 hari dihapus tiap malam (`SIAKAD_NOTIFIKASI_SIMPAN_HARI`).

## Deploy

Migration: `2027_01_14_000000_create_notifikasi_ortu` (tabel baru dan tiga kolom baru di `orang_tua`, tidak mengubah data lama).

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Pastikan cron scheduler sudah jalan (`* * * * * php artisan schedule:run`). Email dikirim tiap menit dan pengingat tagihan dicek tiap jam lewat scheduler itu.
4. Kalau mau email: isi `MAIL_*` dan `SIAKAD_NOTIFIKASI_EMAIL=true` di `.env`, lalu `php artisan config:cache`. Coba dulu dengan satu akun orang tua milik sendiri.
5. Nyalakan **Notifikasi orang tua** di Pengaturan → Modul sekolah yang mau memakainya.

Rollback: matikan modul, lalu `php artisan migrate:rollback --step=1`.
