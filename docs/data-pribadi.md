# Data pribadi siswa (UU PDP)

Siakad menyimpan data pribadi siswa, yaitu data anak. UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) berlaku penuh sejak 17 Oktober 2024. Dalam UU itu, **sekolah adalah pengendali data** (yang menentukan untuk apa data dipakai) dan **penyedia siakad adalah prosesor data** (yang memproses atas perintah sekolah). Halaman ini menjelaskan apa yang sudah disediakan aplikasi dan apa yang masih harus diurus di luar aplikasi.

> Ini bukan nasihat hukum. Template di `docs/templat/` perlu dicek oleh ahli hukum sebelum dipakai dengan sekolah.

## Data yang disimpan

| Data | Dari siapa | Catatan |
| --- | --- | --- |
| Identitas siswa: nama, NISN, NIS, tempat dan tanggal lahir, jenis kelamin, agama, alamat, telepon, nama ayah dan ibu, foto | Admin sekolah (form atau impor Excel) | |
| NIK siswa | Admin sekolah | **Disimpan terenkripsi** dengan `APP_KEY`. Tidak tampil di daftar dan tidak ikut di JSON. |
| Nomor HP orang tua, akun orang tua | Admin sekolah | Dipakai untuk login orang tua (modul ortu) |
| Nilai, rapor, presensi, ekstrakurikuler, kokurikuler, catatan wali | Guru dan wali kelas | |
| Identitas guru: nama, NIP, NUPTK, email, telepon, alamat, foto | Admin sekolah | |
| Password | Pemilik akun | Disimpan sebagai hash (bcrypt), tidak bisa dibaca siapa pun |

**Penting:** `APP_KEY` di `.env` dipakai untuk membuka NIK. Kalau `APP_KEY` hilang atau diganti, NIK yang tersimpan tidak bisa dibaca lagi. Simpan salinan `.env` di tempat yang aman, terpisah dari backup database.

## Log akses data

Setiap kali seseorang **melihat data lengkap siswa, mengubah atau menghapusnya, membuka atau mencetak rapor, membuka leger kelas, atau mengunduh daftar password awal**, aplikasi mencatat siapa, kapan, dari alamat IP mana dan data siswa atau kelas mana (tabel `log_akses`). Isi datanya tidak dicatat: untuk perubahan hanya nama kolomnya, misalnya "Kolom: alamat, nik".

- Admin sekolah membacanya di **Pengaturan → Log Akses Data**, dan dari tombol **Riwayat akses data** di halaman ubah siswa (log untuk satu siswa).
- Bantuan dari pengelola siakad (masuk sebagai admin) ditandai "dibantu pengelola siakad".
- Siswa yang membuka datanya sendiri tidak dicatat. Perubahan dari perintah artisan juga tidak.
- Log yang lebih tua dari `SIAKAD_LOG_AKSES_HARI` hari (bawaan 365) dihapus tiap malam pukul 01.30 WIB oleh `php artisan model:prune`, yang dijalankan scheduler. Pastikan cron scheduler sudah jalan di server (`* * * * * cd /path/siakad && php artisan schedule:run >> /dev/null 2>&1`).

Halaman yang mencatat akses diberi middleware `catat:aksi,parameter` di `routes/web.php`. Halaman baru yang membuka data pribadi siswa sebaiknya diberi middleware ini juga.

## Ekspor data sekolah

Pengelola bisa mengunduh **semua data satu sekolah** dalam satu file ZIP dari halaman sekolah di `/pengelola` (kartu **Data sekolah → Ekspor data (ZIP)**), atau dari terminal:

```bash
php artisan siakad:ekspor-sekolah mtsalfajar --ke=/home/USER/mtsalfajar.zip
```

Isinya satu file CSV per tabel (UTF-8, dipisah koma), foto siswa dan guru, dan `README.txt` berisi jumlah baris per tabel. Password dan token login tidak ikut. NIK sudah didekripsi supaya bisa dibaca sekolah. Setiap ekspor dicatat di log pengelola.

Dipakai saat sekolah meminta salinan datanya, atau saat sekolah berhenti berlangganan. File ini berisi data pribadi anak: kirim ke sekolah lewat jalur yang aman (misalnya diserahkan langsung atau lewat tautan berpassword), lalu hapus salinanmu.

## Hapus data sekolah

Untuk sekolah yang sudah berhenti dan tidak memerlukan datanya lagi:

1. Ekspor datanya dulu dan serahkan ke sekolah.
2. Hentikan sekolah di halaman pengelola (kalau belum).
3. Di kartu **Data sekolah**, ketik slug sekolah lalu tekan **Hapus semua data**.

Semua baris sekolah itu di semua tabel, baris sekolahnya sendiri, dan foto siswa dan gurunya dihapus dalam satu transaksi. Tidak bisa dibatalkan. Log pengelola tetap ada dengan keterangan nama sekolah dan jumlah baris yang dihapus. **Backup database lama masih berisi data sekolah itu** sampai backup itu terhapus sesuai masa simpannya (`SIAKAD_BACKUP_HARI` di server, `SIAKAD_BACKUP_LUAR_HARI` di penyimpanan luar, lihat operasional.md); sebutkan masa simpan backup yang lebih lama di perjanjian dengan sekolah.

Daftar tabel yang diekspor dan dihapus ada di `App\Support\TabelSekolah`. Tabel baru yang punya kolom `sekolah_id` wajib ditambahkan di sana (tesnya akan gagal kalau lupa).

## Yang perlu diurus di luar aplikasi

- **Perjanjian pemrosesan data** antara kamu (prosesor) dan tiap sekolah (pengendali). Template: [`docs/templat/perjanjian-pemrosesan-data.md`](templat/perjanjian-pemrosesan-data.md).
- **Kebijakan privasi** yang bisa dibaca sekolah, guru, siswa dan orang tua. Template: [`docs/templat/kebijakan-privasi.md`](templat/kebijakan-privasi.md).
- **Persetujuan orang tua atau wali.** UU PDP mensyaratkan persetujuan orang tua atau wali untuk memproses data pribadi anak. Biasanya sekolah yang meminta persetujuan ini (misalnya di formulir pendaftaran). Cek bersama ahli hukum apakah formulir sekolah sudah mencakup pemakaian aplikasi pihak ketiga seperti siakad.
- **Kalau terjadi kebocoran data,** UU PDP mewajibkan pemberitahuan tertulis kepada subjek data dan lembaga paling lambat 3 x 24 jam. Siapkan langkahnya bersama sekolah sebelum terjadi: siapa yang menghubungi siapa, dan apa yang dicatat.
- **Keamanan server:** HTTPS untuk semua alamat, akses SSH dengan kunci (bukan password), database tidak terbuka ke internet, dan update keamanan sistem operasi rutin.

## Deploy

Satu migration baru, `2027_01_07_000000_create_log_akses`, yang hanya menambah tabel `log_akses`. Tidak ada data lama yang diubah.

1. Backup database (lihat docs/multi-sekolah.md, langkah 1).
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`.
3. `php artisan migrate --force`, lalu `php artisan optimize:clear` (atau cache ulang seperti biasa).
4. Pastikan cron scheduler sudah ada: `crontab -l` harus berisi `php artisan schedule:run`. Kalau belum, tambahkan baris di bagian Log akses data di atas.
5. Opsional: isi `SIAKAD_LOG_AKSES_HARI` di `.env` kalau masa simpan log bukan 365 hari, lalu `php artisan config:cache`.
6. `php artisan up`. Buka satu siswa di halaman ubah, lalu cek **Pengaturan → Log Akses Data**: harus ada satu baris "Melihat data siswa".

Perubahan lain yang terlihat: foto siswa dan guru baru disimpan dengan nama acak (foto lama tidak diubah), dan foto SVG tidak diterima lagi.

Kalau ada masalah: `php artisan migrate:rollback --step=1` menghapus tabel `log_akses` saja, lalu kembali ke kode sebelumnya.
