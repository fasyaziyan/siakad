# Deploy ke server

Panduan ini sudah dicoba dari awal sampai akhir di server tiruan (Ubuntu, nginx, PHP-FPM 8.3, MariaDB 10.11): instal baru dari nol, dan upgrade database siakad versi 2022 (92 siswa, 14 guru, 920 nilai) ke versi ini. Langkah per fitur dan rollback-nya tetap ada di dokumen fiturnya; dokumen ini merangkum urutannya. Sejak itu PHP minimal naik ke 8.4 (dibutuhkan versi aman OpenSpout, pembaca Excel); perintah di bawah sudah memakai 8.4.

- Server baru, belum ada data: **Instal baru**.
- Server MTs Al Fajar yang masih memakai kode lama: **Upgrade dari versi lama**.
- Server yang sudah memakai versi ini: **Deploy berikutnya**.

## Kebutuhan server

- PHP **8.4** atau lebih baru dengan ekstensi `mbstring`, `xml`, `zip`, `gd`, `curl`, `intl`, `mysql` (di Ubuntu: `php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-zip php8.4-gd php8.4-curl php8.4-intl`). Cek dengan `php -v` dan `composer check-platform-reqs --no-dev`.
- MySQL 8.0 atau MariaDB 10.11, plus `mysqldump` (paket `mariadb-client` atau `mysql-client`) untuk backup harian.
- Composer 2, git, unzip.
- nginx (atau Apache) dan cron.
- Node **tidak** perlu: hasil build CSS dan JS (`public/build`) ikut di repo.

Kode versi 2022 memakai Laravel 8 dan PHP 7.x/8.0. Kalau server lama masih PHP di bawah 8.4, pasang PHP 8.4 **di samping** PHP lama (di Ubuntu lewat PPA `ondrej/php`), jangan menghapus yang lama: kode lama masih perlu PHP lama kalau harus rollback. Setelah itu arahkan nginx ke socket PHP 8.4 (`/run/php/php8.4-fpm.sock`) dan pakai `php8.4` untuk artisan, composer dan cron.

## User dan hak akses folder

PHP-FPM berjalan sebagai user web (di Ubuntu `www-data`). Folder `storage` dan `bootstrap/cache` harus bisa ditulis user itu. Kalau tidak, semua halaman membalas **500** dan log error pun tidak bisa ditulis. Ini yang terjadi di gladi setelah `git pull` dan `migrate` dijalankan sebagai root.

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
```

Supaya file baru (cache, log, backup, foto) tidak kembali dimiliki root, jalankan perintah artisan dan cron sebagai user web juga:

```bash
sudo -u www-data php artisan migrate --force
sudo crontab -u www-data -e
```

Kode (`git pull`, `composer install`) boleh dijalankan user lain, asal folder di atas tetap milik user web. Ulangi `chown` di atas kalau ragu.

## Setelan .env untuk produksi

Mulai dari `.env.example`, lalu ubah:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://siakad.id
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true
APP_LOCALE=id

DB_DATABASE=siakad
DB_USERNAME=siakad
DB_PASSWORD=...

SIAKAD_DOMAIN=siakad.id
SIAKAD_HOST_PENGELOLA=admin.siakad.id
```

- `APP_DEBUG=false` wajib: dengan `true`, halaman error menampilkan isi `.env`, termasuk password database.
- `APP_LOCALE=id` membuat pesan validasi bawaan tampil dalam bahasa Indonesia (berkas `resources/lang/id`). `.env` lama yang masih berisi `APP_LOCALE=en` perlu diganti.
- `SESSION_SECURE_COOKIE=true` hanya kalau situs dibuka lewat HTTPS. Biarkan `SESSION_DOMAIN` kosong supaya sesi tiap subdomain sekolah terpisah.
- `SIAKAD_DOMAIN`, `SIAKAD_SEKOLAH_BAWAAN` dan `SIAKAD_HOST_PENGELOLA`: lihat multi-sekolah.md. Selama hanya ada satu sekolah, semuanya boleh kosong.
- `SIAKAD_ZONA_WAKTU`, `SIAKAD_BACKUP_*`: lihat operasional.md. `SIAKAD_FOTO_FOLDER`: lihat data-pribadi.md.
- `SIAKAD_PROXY_TEPERCAYA`: lihat **Di belakang proxy** di bawah.
- `SIAKAD_LOGIN_BATAS_IP` (bawaan 50): percobaan login salah per alamat IP per 10 menit, untuk semua akun sekolah. Satu lab komputer biasanya keluar lewat satu IP, jadi naikkan kalau siswa satu sekolah sering tertahan bersamaan.

**`APP_KEY` jangan pernah diganti** di server yang sudah berisi data: NIK dan data pribadi lain dienkripsi dengan kunci ini, dan tidak bisa dibuka lagi kalau kuncinya hilang. Simpan salinan `.env` di luar server (password manager), bersama kunci backup.

Setelah mengubah `.env`, jalankan `php artisan config:cache`.

## Web server

Contoh nginx untuk sekolah di subdomain `*.siakad.id` dan halaman pengelola di `admin.siakad.id`. Arahkan `root` ke folder `public`, bukan ke folder siakad:

```nginx
server {
    listen 80;
    server_name siakad.id *.siakad.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    http2 on;
    server_name siakad.id *.siakad.id;
    root /var/www/siakad/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/siakad.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/siakad.id/privkey.pem;

    # Foto dan impor Excel maksimal 2 MB.
    client_max_body_size 8m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

- Sertifikat untuk `*.siakad.id` harus sertifikat wildcard. Let's Encrypt memberikannya hanya lewat tantangan DNS (`certbot certonly --manual --preferred-challenges dns -d siakad.id -d '*.siakad.id'`, atau plugin DNS penyedia domainnya).
- DNS: satu record `A` untuk `siakad.id` dan satu untuk `*.siakad.id` ke IP server.
- Di `php.ini` PHP-FPM, naikkan `upload_max_filesize` ke `4M` (bawaannya 2M, pas di batas foto) lalu `sudo systemctl reload php8.4-fpm`.

Cek: `curl -I https://siakad.id/.env` harus 403 atau 404, dan `https://siakad.id/up` harus 200.

### Di belakang proxy

Kalau HTTPS diputus di depan server (Cloudflare, load balancer, nginx lain), Laravel hanya melihat koneksi `http` dari proxy. Akibatnya action form dan link memakai `http://`, browser menolak atau memperingatkan, dan IP di log akses serta pembatas login adalah IP proxy. Di gladi, form login di belakang proxy HTTPS masih mengirim ke `http://`.

Isi `SIAKAD_PROXY_TEPERCAYA` di `.env`:

```
SIAKAD_PROXY_TEPERCAYA=10.0.0.5            # IP proxy, dipisah koma, boleh rentang 10.0.0.0/8
SIAKAD_PROXY_TEPERCAYA=*                   # siapa pun yang langsung menghubungi server
```

Pakai `*` hanya kalau server tidak bisa dibuka langsung tanpa lewat proxy (firewall hanya menerima IP proxy). Untuk Cloudflare, daftar IP-nya ada di cloudflare.com/ips. Kosongkan kalau tidak ada proxy. Setelah itu `php artisan config:cache`.

## Log server

Kebijakan privasi menjanjikan log nginx, PHP-FPM dan SSH (berisi alamat IP dan halaman yang dibuka) disimpan paling lama `SIAKAD_LOG_SERVER_HARI` hari (bawaan 14). Samakan logrotate di server, misalnya `/etc/logrotate.d/nginx`:

```
/var/log/nginx/*.log {
    daily
    rotate 14
    missingok
    notifempty
    compress
    delaycompress
    sharedscripts
    postrotate
        invoke-rc.d nginx rotate >/dev/null 2>&1 || true
    endscript
}
```

Cek juga `/etc/logrotate.d/php8.4-fpm` dan `/etc/logrotate.d/rsyslog` (untuk `auth.log`), lalu uji dengan `sudo logrotate -d /etc/logrotate.conf`. Kalau angkanya diubah, ubah juga `SIAKAD_LOG_SERVER_HARI`.

## Cron scheduler

Satu baris di crontab user web (`sudo crontab -u www-data -e`):

```
* * * * * cd /var/www/siakad && php artisan schedule:run >> /dev/null 2>&1
```

Ganti `php` dengan `php8.4` kalau server punya beberapa versi PHP. Cek jadwalnya dengan zona waktu siakad:

```bash
php artisan schedule:list --timezone=Asia/Jakarta
```

Tanpa `--timezone`, kolom waktu ditampilkan dalam UTC (backup tampil 19.00, padahal jalan 02.00 WIB).

## Instal baru

1. Siapkan database dan user-nya:

   ```sql
   CREATE DATABASE siakad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'siakad'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT';
   GRANT ALL ON siakad.* TO 'siakad'@'localhost';
   ```

2. Ambil kode dan pasang paketnya:

   ```bash
   cd /var/www
   git clone https://github.com/fasyaziyan/siakad.git
   cd siakad
   composer install --no-dev --optimize-autoloader
   cp .env.example .env      # isi seperti di "Setelan .env untuk produksi"
   php artisan key:generate
   sudo chown -R www-data:www-data storage bootstrap/cache
   ```

3. Buat tabel: `sudo -u www-data php artisan migrate --force`.
4. **Buat sekolah pertama.** Tanpa langkah ini setiap alamat menampilkan halaman "Belum ada sekolah":

   ```bash
   sudo -u www-data php artisan siakad:sekolah-baru --nama="SMP Negeri 1 Contoh" --slug=smpn1contoh --jenjang=smp --naungan=kemendikdasmen \
       --admin-nama="Admin SMPN 1" --admin-email=admin@smpn1contoh.sch.id
   ```

   Password admin ditampilkan sekali; admin diminta menggantinya saat login pertama.
5. Buat akun pengelola: `sudo -u www-data php artisan siakad:pengelola --nama="Ziyan" --email=EMAIL_KAMU`.
6. Opsional, sekolah demo: isi `SIAKAD_DEMO=true` dan `SIAKAD_DEMO_PASSWORD`, `php artisan config:cache`, lalu `sudo -u www-data php artisan siakad:demo` (demo.md).
7. Pasang web server, cron dan `config:cache`, lalu jalankan **Cek setelah deploy**.

## Upgrade dari versi lama

Untuk server MTs Al Fajar yang masih memakai kode 2022. 24 migration jalan sekaligus. Di gladi semuanya `DONE`, jumlah siswa, guru, nilai dan rapor tetap sama, dan password lama tetap bisa dipakai login. Kerjakan saat sekolah tidak memakai aplikasi, misalnya malam hari.

1. **Backup database dan `.env`:**

   ```bash
   mysqldump --single-transaction --routines --triggers -u USER -p NAMA_DATABASE > siakad-sebelum-upgrade-$(date +%F).sql
   ls -lh siakad-sebelum-upgrade-*.sql      # pastikan ukurannya wajar, bukan 0
   cp .env ~/env-sebelum-upgrade
   ```

   Simpan salinan keduanya di luar server.

2. **Salin foto siswa dan guru.** `git pull` di langkah 5 menghapus 35 foto lama yang dulu ikut ter-commit (data-pribadi.md, **Deploy foto**):

   ```bash
   cp -a public/img ~/img-sebelum-upgrade
   ```

3. **Cek kolom lama `n_tik`:** `SELECT COUNT(*) FROM rapot WHERE TRIM(COALESCE(n_tik, '')) <> '';` harus 0. Kalau tidak, lihat multi-sekolah.md langkah 2.
4. Pastikan PHP 8.4 sudah terpasang (**Kebutuhan server**). Lalu `php artisan down`.
5. Ambil kode baru:

   ```bash
   git pull
   composer install --no-dev --optimize-autoloader
   sudo chown -R www-data:www-data storage bootstrap/cache
   ```

   Kalau folder di server di-clone sebelum 24 Desember 2026, `git pull` gagal karena riwayat repo sudah ditulis ulang (data-pribadi.md, **Riwayat git**). Cek dulu dengan `git status` bahwa tidak ada perubahan kode di server yang perlu disimpan, karena perintah kedua membuangnya. Lalu ganti `git pull` dengan:

   ```bash
   git fetch origin
   git reset --hard origin/master
   ```

6. Tambahkan setelan baru ke `.env` (lihat **Setelan .env untuk produksi**; `APP_KEY` tetap yang lama), lalu:

   ```bash
   sudo -u www-data php artisan migrate --force
   sudo -u www-data php artisan optimize:clear
   sudo -u www-data php artisan config:cache
   ```

   Semua migration harus `DONE`. Cek `php artisan siakad:sekolah`: satu sekolah, MTs Al Fajar Kandat, dengan jumlah guru dan siswa aktif seperti sebelumnya.

7. **Kembalikan dan pindahkan foto:**

   ```bash
   cp -an ~/img-sebelum-upgrade/. public/img/
   sudo chown -R www-data:www-data public/img
   sudo -u www-data php artisan siakad:pindah-foto
   ```

   `chown` perlu supaya foto lama bisa dihapus dari `public/img` setelah disalin. Kalau tidak bisa, perintahnya berhenti dengan pesan merah dan daftar foto yang masih terbuka tanpa login.

8. Buat akun pengelola: `sudo -u www-data php artisan siakad:pengelola --nama="Ziyan" --email=EMAIL_KAMU`.
9. Pasang cron sebagai user web (**Cron scheduler**), lalu `php artisan up` dan jalankan **Cek setelah deploy**.

**Kalau gagal:** `php artisan down`, pulihkan database dari backup (`mysql -u USER -p NAMA_DATABASE < siakad-sebelum-upgrade-TANGGAL.sql`), kembalikan kode lama (`git checkout 3d0ff76` atau commit yang tadinya dipakai, `composer install`), arahkan nginx ke PHP lama, kembalikan `.env` dan foto, lalu `php artisan up`. Jangan memakai `migrate:rollback` untuk upgrade sebesar ini.

## Deploy berikutnya

```bash
mysqldump --single-transaction -u USER -p NAMA_DATABASE > siakad-sebelum-$(date +%F).sql
php artisan down
git pull
composer install --no-dev --optimize-autoloader
sudo chown -R www-data:www-data storage bootstrap/cache
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize:clear
sudo -u www-data php artisan config:cache
php artisan up
```

Baca dulu bagian **Deploy** di dokumen fitur yang berubah dan catatan perubahan di halaman pengelola: kadang ada langkah tambahan.

## Cek setelah deploy

- [ ] `https://ALAMAT_SEKOLAH/login` terbuka, action formnya `https://` (lihat sumber halaman).
- [ ] Login admin, guru (NIP) dan siswa (NISN) dengan password lama.
- [ ] Buka data siswa, input nilai, dan cetak satu rapor PDF.
- [ ] Foto siswa dan guru tampil di profil, dan alamat foto lama (`https://ALAMAT_SEKOLAH/img/siswa/NAMA_FILE`) tidak terbuka lagi.
- [ ] `/pengelola` (atau `admin.siakad.id/pengelola`) bisa login; menu Error kosong.
- [ ] `php artisan schedule:list --timezone=Asia/Jakarta` menampilkan backup 02.00.
- [ ] `sudo -u www-data php artisan siakad:backup` berhasil, lalu kartu Backup terakhir di `/pengelola` terisi.
- [ ] `storage/logs/laravel.log` tidak berisi error baru.
- [ ] Sekali sebulan: coba pulihkan backup ke database lain dan bandingkan jumlah siswa dan nilai (operasional.md, **Memulihkan**).
