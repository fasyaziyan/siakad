# Data pribadi siswa (UU PDP)

Siakad menyimpan data pribadi siswa, yaitu data anak. UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) berlaku penuh sejak 17 Oktober 2024. Dalam UU itu, **sekolah adalah pengendali data** (yang menentukan untuk apa data dipakai) dan **penyedia siakad adalah prosesor data** (yang memproses atas perintah sekolah). Halaman ini menjelaskan apa yang sudah disediakan aplikasi dan apa yang masih harus diurus di luar aplikasi.

> Ini bukan nasihat hukum. Template di `docs/templat/` perlu dicek oleh ahli hukum sebelum dipakai dengan sekolah.

## Data yang disimpan

| Data | Dari siapa | Catatan |
| --- | --- | --- |
| Identitas siswa: nama, NISN, NIS, tempat dan tanggal lahir, jenis kelamin, agama, alamat, telepon, nama ayah dan ibu, foto | Admin sekolah (form atau impor Excel) | |
| NIK siswa | Admin sekolah | **Disimpan terenkripsi** dengan `APP_KEY`. Tidak tampil di daftar dan tidak ikut di JSON. |
| Nomor HP orang tua, akun orang tua | Admin sekolah | Dipakai untuk login orang tua (modul ortu) |
| Email orang tua dan notifikasinya | Orang tua sendiri (dikonfirmasi lewat tautan) | Dipakai untuk notifikasi (modul notifikasi). Notifikasi dihapus setelah 180 hari, lihat `docs/notifikasi-ortu.md` |
| Nilai, rapor, presensi, ekstrakurikuler, kokurikuler, catatan wali | Guru dan wali kelas | |
| Identitas guru: nama, NIP, NUPTK, email, telepon, alamat, foto | Admin sekolah | |
| Password | Pemilik akun | Disimpan sebagai hash (bcrypt), tidak bisa dibaca siapa pun |

**Penting:** `APP_KEY` di `.env` dipakai untuk membuka NIK. Kalau `APP_KEY` hilang atau diganti, NIK yang tersimpan tidak bisa dibaca lagi. Simpan salinan `.env` di tempat yang aman, terpisah dari backup database.

## Foto siswa dan guru

Foto disimpan di `storage/app/foto/siswa/` dan `storage/app/foto/guru/` (atau `SIAKAD_FOTO_FOLDER`), di luar folder `public`. Foto hanya bisa dibuka lewat `/foto/siswa/{id}` dan `/foto/guru/{id}` oleh akun sekolah yang sama yang boleh melihat orangnya:

| Foto | Yang boleh membuka |
| --- | --- |
| Siswa | Admin sekolah, wali kelasnya, siswa itu sendiri, orang tua yang tertaut |
| Guru | Admin sekolah, guru itu sendiri |

Browser boleh menyimpan foto itu sehari, proxy dan CDN tidak (`Cache-Control: private`).

Dulu foto disimpan di `public/img/siswa/` dan `public/img/guru/`, yang bisa dibuka siapa pun yang tahu alamatnya, dan 35 foto lama ikut ter-commit di repo. Kedua folder itu sekarang di `.gitignore` dan sudah dikeluarkan dari git. Foto yang masih ada di sana tetap tampil sampai dipindah dengan `php artisan siakad:pindah-foto` (lihat **Deploy foto** di bawah).

**Riwayat git:** pada 24 Desember 2026 riwayat semua branch ditulis ulang tanpa kedua folder itu, jadi clone baru dari branch mana pun tidak lagi membawa foto. Nomor commit sebelum tanggal itu berubah. Commit lama di pull request lama masih tersimpan di GitHub sampai GitHub Support menghapusnya. Clone dari sebelum tanggal itu masih berisi foto: clone ulang, dan jangan push atau merge branch lamanya, karena fotonya ikut kembali.

## Log akses data

Setiap kali seseorang **melihat data lengkap siswa, mengubah atau menghapusnya, membuka atau mencetak rapor, membuka leger kelas, mengunduh salinan data siswa, atau mengunduh daftar password awal**, aplikasi mencatat siapa, kapan, dari alamat IP mana dan data siswa atau kelas mana (tabel `log_akses`). Isi datanya tidak dicatat: untuk perubahan hanya nama kolomnya, misalnya "Kolom: alamat, nik".

- Admin sekolah membacanya di **Pengaturan → Log Akses Data**, dan dari tombol **Riwayat akses data** di halaman ubah siswa (log untuk satu siswa).
- Bantuan dari pengelola siakad (masuk sebagai admin) ditandai "dibantu pengelola siakad".
- Tombol **Akses oleh penyedia** di halaman itu membuka daftar kapan pengelola siakad masuk sebagai admin (dengan alasannya), mengekspor data sekolah, atau membuat password admin baru. Daftar ini dari log pengelola, hanya untuk sekolah itu, dan disimpan `SIAKAD_LOG_PENGELOLA_HARI` hari (bawaan 730, paling sedikit 365), bukan mengikuti masa simpan log akses. Nama dan alamat IP pengelola tidak ditampilkan. Akses langsung ke server, database atau backup tidak tercatat di aplikasi.
- Siswa yang membuka datanya sendiri tidak dicatat. Perubahan dari perintah artisan juga tidak.
- Log yang lebih tua dari `SIAKAD_LOG_AKSES_HARI` hari (bawaan 365) dihapus tiap malam pukul 01.30 WIB oleh `php artisan model:prune`, yang dijalankan scheduler. Pastikan cron scheduler sudah jalan di server (`* * * * * cd /path/siakad && php artisan schedule:run >> /dev/null 2>&1`).

Halaman yang mencatat akses diberi middleware `catat:aksi,parameter` di `routes/web.php`. Halaman baru yang membuka data pribadi siswa sebaiknya diberi middleware ini juga.

## Salinan data satu siswa

Siswa dan orang tua berhak meminta salinan datanya, dan sekolah menanggapinya paling lambat 3 x 24 jam. Admin sekolah membuka halaman ubah siswa (juga untuk siswa lulus atau keluar) lalu menekan **Unduh salinan data**. Hasilnya satu ZIP:

- `data-siswa.xlsx`: data diri (termasuk NIK), riwayat kelas, nilai, rapor, ekstrakurikuler, kokurikuler, presensi, tagihan, pembayaran, tabungan dan riwayat akses.
- Foto profil dan `BACA-DULU.txt`.

Password, akun dan notifikasi orang tua tidak ikut, karena peminta bisa jadi orang tua yang lain. Riwayat akses hanya menyebut peran, tanpa nama petugas dan alamat IP. Nilai dan rapor yang belum diterbitkan ikut dengan tanda "Belum" di kolom **Rapor diterbitkan**.

Sebelum menyerahkannya, periksa bukti identitas peminta dan baca isinya, terutama nilai yang belum diterbitkan dan kolom catatan. Serahkan lewat jalur yang aman, lalu hapus salinan di komputer sekolah. Setiap unduhan tercatat di Log Akses Data.

Isinya dibuat oleh `App\Services\SalinanDataSiswa`. Tabel baru dengan kolom `id_siswa` wajib ditambahkan di sana (tesnya akan gagal kalau lupa). Salinan data untuk guru belum ada tombolnya.

## Ekspor data sekolah

Pengelola bisa mengunduh **semua data satu sekolah** dalam satu file ZIP dari halaman sekolah di `/pengelola` (kartu **Data sekolah → Ekspor data (ZIP)**), atau dari terminal:

```bash
php artisan siakad:ekspor-sekolah mtsalfajar --ke=/home/USER/mtsalfajar.zip
```

Isinya satu file CSV per tabel (UTF-8, dipisah koma), foto siswa dan guru, dan `README.txt` berisi jumlah baris per tabel. Password dan token login tidak ikut. NIK sudah didekripsi supaya bisa dibaca sekolah. Setiap ekspor dicatat di log pengelola. ZIP per sekolah di backup harian memakai format yang sama tapi NIK-nya tetap terenkripsi (lihat operasional.md).

Dipakai saat sekolah meminta salinan datanya, atau saat sekolah berhenti berlangganan. File ini berisi data pribadi anak: kirim ke sekolah lewat jalur yang aman (misalnya diserahkan langsung atau lewat tautan berpassword), lalu hapus salinanmu.

## Hapus data sekolah

Untuk sekolah yang sudah berhenti, paling lambat 30 hari setelah salinan datanya diserahkan:

1. Ekspor datanya dulu dan serahkan ke sekolah.
2. Hentikan sekolah di halaman pengelola (kalau belum).
3. Di kartu **Data sekolah**, ketik slug sekolah lalu tekan **Hapus semua data**.

Semua baris sekolah itu di semua tabel, baris sekolahnya sendiri, dan foto siswa dan gurunya dihapus dalam satu transaksi. Tidak bisa dibatalkan. Log pengelola tetap ada dengan keterangan nama sekolah dan jumlah baris yang dihapus. **Backup database lama masih berisi data sekolah itu** sampai backup itu terhapus sesuai masa simpannya (`SIAKAD_BACKUP_HARI` di server, `SIAKAD_BACKUP_LUAR_HARI` di penyimpanan luar, lihat operasional.md); sebutkan masa simpan backup yang lebih lama di perjanjian dengan sekolah.

Daftar tabel yang diekspor dan dihapus ada di `App\Support\TabelSekolah`. Tabel baru yang punya kolom `sekolah_id` wajib ditambahkan di sana (tesnya akan gagal kalau lupa).

## Halaman kebijakan privasi

`/privasi` menampilkan kebijakan privasi dari `resources/privasi.md` di alamat setiap sekolah (dengan nama sekolah itu) dan di halaman produk. Penyedia dan kontaknya diambil dari `SIAKAD_PENAGIH_NAMA`, `SIAKAD_PRODUK_EMAIL`, `SIAKAD_PENAGIH_KONTAK` dan `SIAKAD_PENAGIH_ALAMAT`, dan masa simpan dari `SIAKAD_BACKUP_HARI`, `SIAKAD_BACKUP_LUAR_HARI`, `SIAKAD_LOG_AKSES_HARI`, `SIAKAD_LOG_PENGELOLA_HARI`, `SIAKAD_LOG_SERVER_HARI` dan `SIAKAD_NOTIFIKASI_SIMPAN_HARI`. Penyedia hosting dan cadangan diambil dari `SIAKAD_PRIVASI_HOSTING` (bawaan PT Biznet Gio Nusantara), dan kalimat email notifikasi mengikuti `SIAKAD_NOTIFIKASI_EMAIL`. Kontak sekolah diambil dari Pengaturan → Identitas Sekolah (telepon, email, alamat).

Teksnya masih templat. Selama `SIAKAD_PRIVASI_TERBIT` belum `true`, `/privasi` membalas 404 dan tautannya tidak muncul. Langkah menerbitkan:

1. Buka pratinjaunya di menu **Privasi** halaman pengelola (`/pengelola/privasi`).
2. Minta ahli hukum memeriksanya, lalu ubah `resources/privasi.md` kalau perlu. Kata yang diawali titik dua (`:sekolah`, `:kontak_sekolah`, `:penyedia`, `:kontak`, `:tanggal`, `:hari_cadangan`, `:hari_log_akses`, `:hari_log_pengelola`, `:hari_log_server`, `:hari_notifikasi`, `:hosting`, `:email_notifikasi`, `:produk`) diganti otomatis.
3. Isi `.env`: `SIAKAD_PRIVASI_TERBIT=true` dan `SIAKAD_PRIVASI_TANGGAL=2027-01-15` (tanggal terakhir diperbarui), lalu `php artisan config:cache`.

Isi kebijakan ini adalah janji ke sekolah dan orang tua. Sebelum menerbitkan, pastikan:

- Server aplikasi, database dan penyimpanan cadangan benar-benar di Indonesia, di penyedia yang sama dengan `SIAKAD_PRIVASI_HOSTING`.
- Log server dirotasi sesuai `SIAKAD_LOG_SERVER_HARI` (deploy.md, **Log server**).
- Penyedia hosting, email dan penyimpanan cadangan, beserta negaranya, tertulis di perjanjian dengan tiap sekolah.
- `SIAKAD_PRODUK_EMAIL` dan `SIAKAD_PENAGIH_KONTAK` terisi, karena menjadi kontak pelindungan data.
- Telepon atau email tiap sekolah terisi di Identitas Sekolah.
- Data sekolah yang berhenti dihapus paling lambat 30 hari setelah salinannya diserahkan. Aplikasi tidak menghapusnya sendiri, jadi catat tanggalnya.
- Alasan masuk sebagai admin ditulis dengan jelas, karena admin sekolah bisa membacanya di **Log Akses Data → Akses oleh penyedia**.

Setelah terbit, tautan **Kebijakan privasi** muncul di bawah form login dan di kaki halaman produk.

## Yang perlu diurus di luar aplikasi

- **Perjanjian pemrosesan data** antara kamu (prosesor) dan tiap sekolah (pengendali). Template: [`docs/templat/perjanjian-pemrosesan-data.md`](templat/perjanjian-pemrosesan-data.md).
- **Kebijakan privasi** yang bisa dibaca sekolah, guru, siswa dan orang tua. Template: [`docs/templat/kebijakan-privasi.md`](templat/kebijakan-privasi.md). Versi yang tampil di aplikasi ada di `resources/privasi.md`, lihat **Halaman kebijakan privasi** di bawah.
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

## Deploy foto

Tanpa migration. **Penting:** `git pull` versi ini menghapus 35 foto lama yang dulu ter-commit dari `public/img/` di server, karena file itu sekarang tidak lagi ada di git. Salin dulu folder itu sebelum pull.

1. Backup database seperti biasa, lalu salin foto lama ke luar folder aplikasi:

   ```bash
   cp -a public/img ~/img-lama-$(date +%F)
   ```

2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan optimize:clear`.
3. Kembalikan foto dari salinan (file yang sudah ada tidak ditimpa), beri user web hak tulis, lalu pindahkan sebagai user web:

   ```bash
   cp -an ~/img-lama-YYYY-MM-DD/. public/img/
   sudo chown -R www-data:www-data public/img storage bootstrap/cache
   sudo -u www-data php artisan siakad:pindah-foto
   ```

   Perintah ini hanya memindah foto yang masih dipakai siswa atau guru, menampilkan file yang tidak dipakai siapa pun (dibiarkan di tempatnya), dan aman dijalankan berkali-kali. Jalankan sebagai user web (`www-data` di Ubuntu): kalau dijalankan sebagai root, folder `storage/app/foto` jadi milik root dan foto tidak bisa dibaca aplikasi. Kalau foto lama tidak bisa dihapus dari `public/img`, perintahnya gagal dengan daftar foto yang masih terbuka tanpa login.
4. `php artisan up`.
5. Buka profil satu siswa dan satu guru yang punya foto. Kalau tampil, hapus sisa file di `public/img/siswa/` dan `public/img/guru/` yang disebut "tidak dipakai", lalu hapus salinan `~/img-lama-...`.

Foto ikut di backup harian lewat ZIP per sekolah (`sekolah-{slug}.zip`), tidak di dump database.
