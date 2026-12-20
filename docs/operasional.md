# Operasional: backup, error dan versi

## Scheduler

Backup, jadwal input nilai dan pembersihan log berjalan dari scheduler Laravel. Di server harus ada satu baris cron (`crontab -e` sebagai user yang menjalankan aplikasi):

```
* * * * * cd /path/ke/siakad && php artisan schedule:run >> /dev/null 2>&1
```

Cek jadwalnya dengan `php artisan schedule:list`:

| Waktu | Perintah |
| --- | --- |
| Tiap menit | `update:status` (jadwal input nilai) |
| 01.30 | `model:prune` log akses data (lihat data-pribadi.md) |
| 01.40 | `model:prune` catatan error lebih dari 90 hari |
| 02.00 | `siakad:backup` |

## Backup harian

`php artisan siakad:backup` membuat satu folder per hari di `storage/app/backup/YYYY-MM-DD/` (atau `SIAKAD_BACKUP_FOLDER`):

- `database.sql.gz`: salinan **seluruh database** dengan `mysqldump --single-transaction` (semua sekolah). Ini yang dipakai untuk memulihkan server.
- `sekolah-{slug}.zip`: data tiap sekolah aktif dalam format ekspor data sekolah (CSV per tabel dan foto, lihat data-pribadi.md). Untuk mencari data satu sekolah atau menyerahkannya ke sekolah tanpa membuka seluruh dump.

Folder yang lebih tua dari `SIAKAD_BACKUP_HARI` hari (bawaan 14) dihapus setiap kali backup jalan. Kalau backup gagal (misalnya mysqldump tidak ada atau password salah), perintahnya keluar dengan status gagal dan errornya muncul di menu **Error** halaman pengelola. Halaman pengelola juga memberi peringatan kalau backup terakhir lebih dari 36 jam lalu.

Yang perlu ada di server:

- Program `mysqldump` (biasanya terpasang bersama MySQL/MariaDB). Kalau tidak ada di PATH, isi `SIAKAD_MYSQLDUMP=/path/ke/mysqldump`.
- User database perlu hak `SELECT`, `SHOW VIEW`, `TRIGGER` dan `LOCK TABLES` (user aplikasi biasanya sudah punya).
- Ruang disk: kira-kira 14 x (ukuran dump + ZIP semua sekolah). Cek dengan `du -sh storage/app/backup`.

Jalankan sekali dengan tangan setelah deploy untuk memastikan berhasil:

```bash
php artisan siakad:backup
ls -lh storage/app/backup/$(date +%F)/
```

### Salinan di luar server

Backup di folder ini ada di server yang sama dengan database. Kalau servernya rusak atau hilang, backupnya ikut hilang. Salin folder backup ke tempat lain setiap hari, misalnya dengan `rclone` ke penyimpanan cloud, atau `rsync` ke server lain. Pilihan tempat dan biayanya belum diputuskan; tempat itu menyimpan data pribadi anak, jadi pilih yang bisa dienkripsi dan sebutkan di perjanjian pemrosesan data.

### Memulihkan

Seluruh database (misalnya ke server baru):

```bash
php artisan down
gunzip -c storage/app/backup/2027-01-10/database.sql.gz | mysql -u USER -p NAMA_DATABASE
php artisan up
```

`.env` (terutama `APP_KEY`, untuk membuka NIK) tidak ikut backup ini. Simpan salinannya sendiri di tempat aman.

Satu sekolah saja tidak bisa dipulihkan otomatis dari dump bersama. Ambil baris yang diperlukan dari `sekolah-{slug}.zip` (CSV), atau pulihkan dump ke database sementara lalu salin baris sekolah itu.

## Error aplikasi

Error yang dilaporkan Laravel (bukan 404, 403, form yang tidak valid atau sesi habis) dicatat di tabel `log_error` dan tampil di menu **Error** halaman pengelola, dari semua sekolah:

- Error yang sama di hari yang sama digabung jadi satu baris dengan jumlah kejadiannya.
- Untuk error database, hanya perintah SQL-nya yang disimpan, tanpa nilai-nilainya, supaya data pribadi tidak ikut tercatat.
- Tandai **Selesai** setelah ditangani. Kalau error yang sama terjadi lagi, tandanya hilang.
- Rincian lengkap (stack trace) tetap ada di `storage/logs/laravel.log` di server.
- Catatan lebih dari 90 hari dihapus otomatis.

Belum ada pemberitahuan lewat email atau WhatsApp; itu perlu layanan luar.

## Versi dan catatan perubahan

- Versi yang sedang dipakai ada di `config/siakad.php` (`versi`) dan tampil di footer aplikasi dan halaman pengelola.
- Admin sekolah membaca catatan perubahan di **Pengaturan → Catatan Perubahan** (juga dari tautan versi di footer). Isinya dari `resources/catatan-perubahan.md`, ditulis untuk sekolah, bukan untuk developer.

Setiap rilis:

1. Naikkan `versi` di `config/siakad.php`: angka ketiga untuk perbaikan (1.0.1), angka kedua untuk fitur baru (1.1.0), angka pertama untuk perubahan besar yang mengubah cara kerja sekolah (2.0.0).
2. Tambah bagian `## Versi X.Y.Z` paling atas di `resources/catatan-perubahan.md`, dengan bahasa yang dipahami admin sekolah. Tesnya gagal kalau versinya belum ditulis di sana.
3. Beri tag di git: `git tag vX.Y.Z && git push origin vX.Y.Z`.

## Deploy bagian ini

Satu migration baru, `2027_01_08_000000_create_log_error`, yang hanya menambah tabel `log_error`.

1. Backup database seperti biasa.
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Pastikan cron scheduler ada (lihat atas), lalu jalankan `php artisan siakad:backup` sekali dan cek isinya.
4. Buka `/pengelola`: kartu Backup terakhir harus terisi.

Rollback: `php artisan migrate:rollback --step=1` menghapus tabel `log_error` saja.
