# Operasional: backup, error dan versi

## Scheduler

Backup, jadwal input nilai dan pembersihan log berjalan dari scheduler Laravel. Di server harus ada satu baris cron di crontab user web server (`sudo crontab -u www-data -e` di Ubuntu), supaya backup dan log yang ditulis scheduler tidak dimiliki root (lihat deploy.md):

```
* * * * * cd /path/ke/siakad && php artisan schedule:run >> /dev/null 2>&1
```

Cek jadwalnya dengan `php artisan schedule:list --timezone=Asia/Jakarta`. Tanpa `--timezone`, kolom waktunya ditampilkan dalam UTC (backup tampil 19.00).

Jam di tabel ini menurut `SIAKAD_ZONA_WAKTU` (bawaan `Asia/Jakarta`, WIB), bukan jam UTC server.

| Waktu | Perintah |
| --- | --- |
| Tiap menit | `update:status` (memperbarui status jadwal input nilai di halaman jadwal; buka-tutup input nilai sendiri dihitung dari tanggal, jadi tetap benar walau cron terlambat) |
| 01.30 | `model:prune` log akses data (lihat data-pribadi.md) |
| 01.40 | `model:prune` catatan error lebih dari 90 hari |
| 02.00 | `siakad:backup` |
| 03.00 | `siakad:demo`, hanya kalau `SIAKAD_DEMO=true` (lihat demo.md) |

## Backup harian

`php artisan siakad:backup` membuat satu folder per hari di `storage/app/backup/YYYY-MM-DD/` (tanggal WIB) (atau `SIAKAD_BACKUP_FOLDER`):

- `database.sql.gz`: salinan **seluruh database** dengan `mysqldump --single-transaction` (semua sekolah). Ini yang dipakai untuk memulihkan server.
- `sekolah-{slug}.zip`: data tiap sekolah aktif dalam format ekspor data sekolah (CSV per tabel dan foto, lihat data-pribadi.md). Untuk mencari data satu sekolah tanpa membuka seluruh dump. NIK di sini tetap terenkripsi seperti di database, karena file ini disimpan berhari-hari di server. Untuk menyerahkan data ke sekolah dengan NIK yang bisa dibaca, pakai ekspor dari halaman pengelola atau `php artisan siakad:ekspor-sekolah`.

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

Backup di folder ini ada di server yang sama dengan database. Supaya tetap ada kalau servernya rusak, `siakad:backup` juga mengenkripsi setiap file hari itu dan mengunggahnya ke penyimpanan S3 di luar server. Bisa memakai penyedia apa pun yang S3-compatible, misalnya AWS S3, Cloudflare R2 atau Backblaze B2. Akun dan bucket-nya kamu buat sendiri di penyedia itu.

Isinya dienkripsi di server sebelum diunggah (libsodium, XChaCha20-Poly1305), jadi penyedia penyimpanan tidak bisa membaca data siswa. Tetap sebutkan penyedia itu di perjanjian pemrosesan data sebagai tempat penyimpanan backup.

**Mengatur:**

1. Buat bucket **privat** di penyedia pilihan, lalu buat access key yang hanya boleh menulis, membaca, mendaftar dan menghapus di bucket itu.
2. Buat kunci enkripsi:

   ```bash
   php artisan siakad:backup-kunci
   ```

   Salin baris `SIAKAD_BACKUP_KUNCI=...` ke `.env`. **Simpan juga kunci ini di luar server**, misalnya di password manager. Kalau server hilang, backup di penyimpanan luar hanya bisa dibuka dengan kunci ini.
3. Isi `.env`:

   ```
   SIAKAD_BACKUP_S3_BUCKET=nama-bucket
   SIAKAD_BACKUP_S3_KEY=...
   SIAKAD_BACKUP_S3_SECRET=...
   SIAKAD_BACKUP_S3_REGION=auto
   SIAKAD_BACKUP_S3_ENDPOINT=https://...
   SIAKAD_BACKUP_S3_FOLDER=siakad
   SIAKAD_BACKUP_LUAR_HARI=30
   ```

   `ENDPOINT` dan `REGION` diambil dari halaman bucket di penyedia. Untuk AWS S3 sendiri `ENDPOINT` dikosongkan dan `REGION` diisi region bucket-nya. Kalau penyedia meminta alamat gaya path, isi `SIAKAD_BACKUP_S3_PATH_STYLE=true`.
4. `php artisan config:cache`, lalu uji:

   ```bash
   php artisan siakad:backup-luar --uji
   php artisan siakad:backup
   ```

   Yang pertama menulis, membaca dan menghapus satu file kecil. Yang kedua membuat backup dan mengunggahnya.

Di penyimpanan, setiap hari menjadi satu folder `siakad/YYYY-MM-DD/` berisi `database.sql.gz.enc` dan `sekolah-{slug}.zip.enc`. Folder yang lebih tua dari `SIAKAD_BACKUP_LUAR_HARI` hari (bawaan 30) dihapus setiap kali backup jalan. Kalau penyedia punya aturan hapus otomatis (lifecycle), boleh dipakai juga, asal tidak lebih pendek dari angka itu.

Kalau unggahan gagal (kunci belum diisi, access key salah, bucket penuh), backup di server tetap dibuat, perintahnya keluar dengan status gagal, errornya masuk menu **Error**, dan halaman pengelola menampilkan peringatan merah. Tanpa kunci, tidak ada file yang diunggah sama sekali, supaya data tidak pernah keluar server tanpa enkripsi.

Untuk mengunggah ulang folder yang sudah ada, misalnya setelah memperbaiki pengaturan:

```bash
php artisan siakad:backup-luar                     # folder terbaru
php artisan siakad:backup-luar --tanggal=2027-01-10
```

**Membuka backup dari penyimpanan luar:** unduh file `.enc`-nya, lalu di server siakad mana pun (butuh PHP dengan ekstensi sodium, yang bawaan sejak PHP 7.2):

```bash
php artisan siakad:backup-buka database.sql.gz.enc
# atau dengan kunci yang disimpan di password manager:
php artisan siakad:backup-buka database.sql.gz.enc --kunci="base64:..."
```

Hasilnya `database.sql.gz`, lalu pulihkan seperti di bawah. File yang diubah, terpotong atau dibuka dengan kunci lain ditolak.

Kalau kunci diganti, backup lama di penyimpanan luar tetap hanya bisa dibuka dengan kunci lama. Simpan kunci lama sampai masa simpannya lewat.

### Memulihkan

Seluruh database (misalnya ke server baru):

```bash
php artisan down
gunzip -c storage/app/backup/2027-01-10/database.sql.gz | mysql -u USER -p NAMA_DATABASE
php artisan up
```

`.env` (terutama `APP_KEY`, untuk membuka NIK, dan `SIAKAD_BACKUP_KUNCI`) tidak ikut backup ini. Simpan salinannya sendiri di tempat aman di luar server.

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

## Deploy salinan di luar server

Tanpa migration. Menambah paket `league/flysystem-aws-s3-v3`.

1. `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan optimize:clear`.
2. Atur penyimpanan dan kunci seperti di **Salinan di luar server** di atas, lalu `php artisan config:cache`.
3. `php artisan siakad:backup-luar --uji`, lalu `php artisan siakad:backup`.
4. Buka `/pengelola`: kartu Salinan luar harus berisi tanggal hari ini, tanpa peringatan.

Kalau penyimpanan luar belum diatur, semuanya jalan seperti sebelumnya dan halaman pengelola menampilkan pengingat biru.

## Zona waktu

Aplikasi dan database tetap memakai UTC (`config/app.php`), jadi waktu yang tersimpan tidak berubah. Tanggal "hari ini" dan waktu yang ditampilkan memakai zona waktu sekolah yang dibuka, diatur admin sekolah di **Pengaturan → Identitas Sekolah** (WIB, WITA atau WIT). Halaman pengelola, nama folder backup dan jadwal scheduler memakai `SIAKAD_ZONA_WAKTU` (bawaan `Asia/Jakarta`).

Di kode, pakai `App\Support\WaktuSekolah` (`hariIni()`, `sekarang()`, `tampil()`), bukan `today()` atau `now('Asia/Jakarta')`, untuk semua tanggal yang dilihat sekolah.

**Deploy:** satu migration, `2027_01_10_000000_zona_waktu_sekolah`, yang menambah kolom `sekolah.zona_waktu` dengan isi `Asia/Jakarta` untuk semua sekolah.

1. Backup database seperti biasa.
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Cek `php artisan schedule:list --timezone=Asia/Jakarta`: backup tampil jam 02.00.
4. Sekolah di luar WIB: minta admin sekolahnya memilih WITA atau WIT di Identitas Sekolah.

Mulai versi ini backup jalan jam 02.00 WIB (dulu 02.00 UTC, yaitu 09.00 WIB di jam sekolah).

Rollback: `php artisan migrate:rollback --step=1` menghapus kolom `zona_waktu`.
