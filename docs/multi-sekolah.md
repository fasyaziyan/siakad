# Siakad untuk banyak sekolah

Siakad dipakai banyak sekolah dalam **satu aplikasi dan satu database**. Setiap tabel data sekolah punya kolom `sekolah_id`, dan setiap query disaring ke sekolah yang sedang dibuka.

## Cara kerjanya

- **Tabel `sekolah`**: identitas tiap sekolah (nama, NPSN, jenjang, naungan, kop dan penanda tangan rapor) dan alamat yang membukanya (`slug` untuk subdomain, atau `domain` sendiri).
- **`sekolah_id` di semua tabel data sekolah** (daftarnya di `App\Support\TabelSekolah`). Kolomnya wajib diisi dan foreign key ke `sekolah`. Dua tabel penghubung, `orang_tua_siswa` dan `kokurikuler_kelas`, ikut sekolah tabel induknya.
- **Sekolah dari alamat** (`App\Http\Middleware\TentukanSekolah`, jalan sebelum login dan route model binding):
  1. subdomain `{slug}.{SIAKAD_DOMAIN}`, misalnya `mtsalfajar.siakad.id`;
  2. domain sekolah sendiri (kolom `sekolah.domain`);
  3. `SIAKAD_SEKOLAH_BAWAAN`;
  4. kalau baru ada satu sekolah, sekolah itu.

  Alamat yang tidak cocok membalas 404, sekolah yang dinonaktifkan 403.
- **Saringan otomatis** (`App\Models\Concerns\MilikSekolah`): semua query model, termasuk login, route model binding dan relasi, hanya membaca data sekolah yang dibuka. Data sekolah lain jadi 404. Baris baru otomatis mendapat `sekolah_id` sekolah itu.
- **Form** hanya menerima kelas, guru, tingkat dan semester milik sekolah itu (`SekolahAktif::exists()`).
- **Email login** admin dan guru unik per sekolah, jadi sekolah lain boleh memakai email yang sama.
- **Kriteria penilaian, jadwal input nilai, modul dan bentuk rapor** per sekolah. Lihat [rapor.md](rapor.md) dan [pemakaian-harian.md](pemakaian-harian.md).
- **Perintah artisan** (`siakad:kunci-rapot`, `siakad:riwayat`, `update:status`, ...) jalan tanpa sekolah aktif dan memproses semua sekolah. Baris baru mendapat `sekolah_id` dari siswa, kelas atau mapel yang ditunjuk.

Kode baru yang memakai `DB::table()` atau `DB::select()` **tidak** disaring otomatis. Pakai model, atau tambahkan `where('sekolah_id', SekolahAktif::id())` sendiri, lalu tambah kasusnya di `tests/Feature/IsolasiSekolahTest.php`.

## ID internal siswa dan guru

NISN dan NIP bukan kunci lagi (migration `2026_12_25_000000_id_internal_siswa_guru`):

- Siswa dan guru dikenali dari **ID internal**: `siswa.id_siswa` dan `guru.id_guru`. Semua tabel lain menunjuk ID ini: `detnilai`, `rapot`, `riwayat_kelas`, `log_kunci_rapot` dan `detail_kelas` lewat `id_siswa`; `kelas.id_wali` (wali kelas), `mapel.id_guru`, `detail_guru.id_guru` dan `riwayat_kelas.id_wali`. URL seperti `/siswa/edit/{id}` juga memakai ID ini.
- Siswa dan guru yang sudah ada sebelum migration ini memakai NISN dan NIP lamanya sebagai ID internal (kolomnya hanya diganti nama). Siswa dan guru baru mendapat ULID, misalnya `01JF8Z…`.
- `siswa.nisn` dan `guru.nip` sekarang data biasa: bisa dikoreksi di form ubah, dan unik **per sekolah**. Siswa yang pindah ke sekolah klien lain bisa didaftarkan lagi dengan NISN yang sama.
- `detnilai.snapshot_nip_guru` menyimpan NIP guru (bukan ID internalnya) saat rapor dikunci.

## Identitas sekolah

Admin sekolah mengatur nama, NPSN, jenjang, naungan, kop rapor dan kepala sekolah di menu **Pengaturan → Identitas Sekolah**. Isinya dipakai di menu samping, halaman login, footer, lembar absen dan cetak rapor. Rapor madrasah (naungan Kemenag) memakai jabatan **Kepala Madrasah**. NIP kepala sekolah dicetak kalau diisi.

Di halaman yang sama, kartu **Logo dan warna** mengatur tampilan sekolah (`App\Support\TampilanSekolah`, disimpan di `sekolah.pengaturan['tampilan']`):

- **Logo** (PNG, JPG atau WebP, paling besar 2 MB) tampil di menu, halaman login, tab browser, cetak rapor, kuitansi dan bukti tabungan. Tanpa logo, madrasah memakai lambang Kemenag dan sekolah lain ikon Siakad, dan cetakan tidak memakai gambar. Logo diperkecil dan disimpan sebagai PNG di `storage/app/foto/logo/` (atau `SIAKAD_FOTO_FOLDER`), lalu dibuka lewat `/logo-sekolah` tanpa login, karena halaman login menampilkannya.
- **Warna** dipilih dari tujuh warna tetap, supaya tulisan putih di tombol selalu terbaca. Warna baru ditambah di `TampilanSekolah::WARNA`; kontrasnya dengan putih minimal 4,5 banding 1.
- Ikon aplikasi dan notifikasi di HP orang tua tetap ikon Siakad.

## Login, password dan data nonaktif

- **Login** dari satu form: siswa dengan **NISN**, guru dengan **NIP** atau email, admin dengan email. Email siswa boleh kosong. Percobaan yang salah dibatasi 5 kali per menit untuk tiap akun dan alamat IP. Logout hanya lewat tombol (POST).
- **Ganti password** di menu akun (kanan atas) untuk admin, guru dan siswa: `/ganti-password`.
- **Password baru dari admin:** di halaman ubah guru, siswa dan admin lain ada tombol **Buat password baru**. Password ditampilkan sekali. Akun baru dan akun yang passwordnya dibuat admin **wajib ganti password** saat login berikutnya (kolom `harus_ganti_password`); semua halaman lain diarahkan ke Ganti password. Akun yang sudah ada sebelum migration ini tidak dipaksa.
- **Nonaktif:** guru, kelas dan mapel yang tidak dipakai lagi dinonaktifkan dari halaman ubahnya, bukan dihapus. Data nonaktif hilang dari pilihan form, daftar kerja dan angka dashboard; daftar admin bisa disaring Aktif/Nonaktif/Semua. Nilai dan rapor lama tetap utuh.
  - Guru nonaktif tidak bisa login, dan yang sedang login dikeluarkan. Guru yang masih jadi wali kelas aktif atau mengajar mapel aktif tidak bisa dinonaktifkan sebelum diganti.
  - Akun orang tua yang dinonaktifkan juga langsung dikeluarkan dari sesinya. Akun apa pun yang passwordnya dibuat ulang admin (atau diganti pemiliknya dari perangkat lain) keluar dari sesi lamanya di request berikutnya dengan pesan untuk login lagi. Ganti password sendiri tidak mengeluarkan sesi yang dipakai saat itu.
  - Kelas yang masih punya siswa aktif tidak bisa dinonaktifkan.
  - Mapel nonaktif tidak muncul di daftar pelajaran guru, tidak bisa diisi nilainya, dan tidak ditambahkan ke rapor baru. Nilai yang sudah ada tetap tampil di rapor.

## Halaman pengelola (super admin)

Pengelola siakad (pemilik produk) mengurus semua sekolah di `/pengelola`, dengan akun sendiri yang terpisah dari admin sekolah:

- **Sekolah:** daftar semua sekolah dengan pemakaiannya (admin, guru, siswa aktif, kelas, nilai terisi, kapan nilai terakhir disimpan).
- **Tambah sekolah:** nama, slug, jenjang, naungan dan admin pertama. Password admin dibuat acak dan ditampilkan sekali. Sama dengan `php artisan siakad:sekolah-baru`.
- **Ubah sekolah:** nama, slug, domain sendiri, jenjang dan naungan. Identitas lain (NPSN, alamat, kop, kepala sekolah) tetap diisi admin sekolah di Identitas Sekolah.
- **Hentikan dan aktifkan:** sekolah yang dihentikan membalas 403 untuk semua orang di alamatnya. Datanya tetap utuh.
- **Buat password baru** untuk admin sekolah yang lupa password (ditampilkan sekali).
- **Masuk sebagai admin sekolah** untuk membantu: pilih akun admin dan tulis alasannya. Pengelola dibawa ke alamat sekolah lewat tautan sekali pakai yang berlaku 5 menit (hanya hash-nya yang disimpan). Selama itu ada spanduk kuning di atas halaman sekolah; tombol **Selesai** (atau logout biasa) mencatat kapan bantuan berakhir. Sesi pengelola sendiri tidak pernah dibawa ke alamat sekolah.
- **Ekspor dan hapus data sekolah:** semua data satu sekolah dalam satu ZIP, dan hapus semua data sekolah yang sudah dihentikan. Lihat [data-pribadi.md](data-pribadi.md).
- **Log:** semua tindakan di atas, termasuk login pengelola, tercatat di tabel `log_pengelola` dan terlihat di menu Log dan halaman tiap sekolah. Admin sekolah hanya melihat tindakan yang membuka data sekolahnya (masuk sebagai admin, ekspor, password admin baru), lihat [data-pribadi.md](data-pribadi.md).

Akun pengelola dibuat dari terminal saja:

```bash
php artisan siakad:pengelola --nama="Ziyan" --email=EMAIL_KAMU
php artisan siakad:pengelola --email=EMAIL_KAMU --password-baru   # kalau lupa password
php artisan siakad:pengelola --email=EMAIL_KAMU --reset-dua-langkah   # kalau HP authenticator hilang
```

**Verifikasi dua langkah wajib** untuk pengelola, karena satu akun ini bisa membuka data semua sekolah. Saat login pertama (atau pertama kali setelah fitur ini ada), pengelola hanya bisa membuka **Keamanan Akun** (`/pengelola/keamanan`): masukkan kunci penyiapan yang tampil ke aplikasi authenticator (Google Authenticator, Microsoft Authenticator, Aegis), lalu ketik kode 6 angkanya. Setelah itu setiap login meminta kode dari aplikasi setelah password, dalam 5 menit. Kode yang sudah dipakai tidak bisa dipakai lagi. Kunci rahasianya disimpan terenkripsi dengan `APP_KEY`. Verifikasi dua langkah tidak bisa dimatikan dari aplikasi; kalau HP hilang, hapus dengan perintah di atas dari server, lalu aktifkan lagi dengan kunci baru.

Login pengelola dibatasi 5 kali salah per menit untuk tiap email, 20 kali salah per 10 menit untuk tiap alamat IP, dan 5 kode salah per menit. Isi `SIAKAD_HOST_PENGELOLA` (misalnya `admin.siakad.id`) begitu ada lebih dari satu sekolah: `/pengelola` lalu hanya terbuka di alamat itu (alamat sekolah membalas 404), dan alamat itu tidak membuka sekolah mana pun. Selama `SIAKAD_HOST_PENGELOLA` kosong tapi `SIAKAD_DOMAIN` diisi, `/pengelola` tetap ditolak di subdomain sekolah dan domain sendiri sekolah, dan hanya terbuka di alamat lain (misalnya alamat IP server). Slug `www`, `admin`, `pengelola`, `api` dan `mail` tidak bisa dipakai sekolah.

## Deploy ke server MTs Al Fajar (data yang sedang dipakai)

Ada lima migration: `2026_12_24_000000_create_sekolah_dan_sekolah_id`, `2026_12_25_000000_id_internal_siswa_guru`, `2026_12_26_000000_create_pengelola`, `2026_12_27_000000_login_password_dan_nonaktif` dan `2026_12_27_100000_hapus_kolom_lama`. Yang pertama membuat sekolah pertama, **MTs Al Fajar Kandat** (slug `mtsalfajar`), dengan identitas yang selama ini ditulis di kode, lalu mengisi `sekolah_id` semua baris dengan sekolah itu. Tidak ada baris yang dihapus atau diubah selain kolom baru. Yang kedua mengganti nama kolom `nisn`/`nip` jadi ID internal dan menyalin NISN dan NIP ke kolom datanya. Yang ketiga hanya menambah tabel baru `pengelola` dan `log_pengelola`. Yang keempat menambah kolom `harus_ganti_password` dan `aktif` (data lama tetap aktif dan tidak dipaksa ganti password) dan membuat email siswa boleh kosong. Yang kelima menghapus kolom lama `level` (users, guru, siswa) dan `rapot.n_tik`. Semuanya dicoba di SQLite, MySQL 8.0 dan MariaDB 10.11 (CI), termasuk rollback.

1. **Backup database dulu.** Ini data nilai dan rapor yang sedang dipakai.

   ```bash
   mysqldump --single-transaction --routines --triggers -u USER -p NAMA_DATABASE > siakad-sebelum-multi-sekolah-$(date +%F).sql
   ls -lh siakad-sebelum-multi-sekolah-*.sql   # pastikan ukurannya wajar, bukan 0
   grep -c "CREATE TABLE" siakad-sebelum-multi-sekolah-*.sql
   ```

   Simpan salinannya di luar server (laptop atau Google Drive).

2. **Cek kolom lama `n_tik`** (nilai Informatika dari modul rapor lama yang sudah dihapus):

   ```sql
   SELECT COUNT(*) FROM rapot WHERE TRIM(COALESCE(n_tik, '')) <> '';
   ```

   Kalau hasilnya 0, lanjut. Kalau tidak, migration `hapus_kolom_lama` akan berhenti tanpa mengubah apa pun. Simpan dulu nilainya, misalnya `SELECT nisn, id_kuri, id_kelas, n_tik FROM rapot WHERE TRIM(COALESCE(n_tik, '')) <> '' INTO OUTFILE ...` atau ekspor dari phpMyAdmin, lalu kabari aku sebelum mengosongkannya, supaya kita putuskan apakah nilainya perlu dipindah ke mapel Informatika.
3. Tutup aplikasi sementara: `php artisan down`.
4. Ambil kode baru dan pasang paketnya: `git pull`, lalu `composer install --no-dev --optimize-autoloader` (paket `laravel/ui` dan `livewire/livewire` ikut terhapus).
5. Jalankan migration: `php artisan migrate --force`. Harus muncul `... DONE` untuk kelima migration di atas (yang belum pernah jalan saja).
6. Bersihkan cache: `php artisan optimize:clear` (atau `php artisan config:cache`, `php artisan route:cache` dan `php artisan view:cache` kalau biasa memakai cache). Hapus juga `public/vendor/livewire` kalau ada.
7. Cek hasilnya: `php artisan siakad:sekolah`. Harus ada satu sekolah, MTs Al Fajar Kandat, dengan jumlah guru dan siswa aktif yang sama seperti sebelumnya.
8. Buat akun pengelola kamu: `php artisan siakad:pengelola --nama="Ziyan" --email=EMAIL_KAMU`, simpan passwordnya, lalu login di `/pengelola` dan cek daftar sekolahnya.
9. Buka lagi: `php artisan up`. Login sebagai admin, buka **Pengaturan → Identitas Sekolah** dan cek isinya, lalu cetak satu rapor dan bandingkan kopnya. Perubahan yang terlihat: jabatan penanda tangan **Kepala Madrasah** (dulu Kepala Sekolah), kolom login menerima NISN dan NIP, dan menu Ganti password untuk semua peran.

`SIAKAD_DOMAIN` dan `SIAKAD_SEKOLAH_BAWAAN` belum perlu diisi selama hanya ada satu sekolah: semua alamat membuka MTs Al Fajar.

**Kalau ada masalah:** `php artisan migrate:rollback --step=5` (atau sebanyak migration di atas yang baru dijalankan) mengembalikan kolom `level` dan `n_tik` (kosong), menghapus kolom `aktif` dan `harus_ganti_password`, menghapus tabel pengelola, mengembalikan nama kolom NISN/NIP dan menghapus tabel `sekolah` dan kolom `sekolah_id` tanpa menghapus data lain, lalu kembali ke kode sebelumnya. Rollback ini hanya aman **sebelum** ada sekolah kedua (data semua sekolah akan bercampur) dan sebelum ada siswa atau guru baru atau NISN/NIP yang dikoreksi; migration ID internal menolak rollback kalau sudah ada. Kalau ragu, pulihkan dari backup: `mysql -u USER -p NAMA_DATABASE < siakad-sebelum-multi-sekolah-TANGGAL.sql`.

## Menambah sekolah kedua

1. Siapkan domain, misalnya `siakad.id`, dengan DNS wildcard `*.siakad.id` ke server, dan virtual host web server untuk `*.siakad.id` (sertifikat HTTPS wildcard).
2. Di `.env`:

   ```
   SIAKAD_DOMAIN=siakad.id
   SIAKAD_SEKOLAH_BAWAAN=mtsalfajar
   SIAKAD_HOST_PENGELOLA=admin.siakad.id
   ```

   `SIAKAD_SEKOLAH_BAWAAN` menjaga alamat lama MTs Al Fajar tetap terbuka. `SIAKAD_HOST_PENGELOLA` memindahkan halaman pengelola ke `admin.siakad.id/pengelola`. Biarkan `SESSION_DOMAIN` kosong, supaya sesi login tiap subdomain terpisah. Lalu `php artisan config:cache`.
3. Buat sekolahnya di `/pengelola` (**Tambah sekolah**), atau dari terminal:

   ```bash
   php artisan siakad:sekolah-baru --nama="SMP Negeri 1 Contoh" --slug=smpn1contoh --jenjang=smp --naungan=kemendikdasmen \
       --admin-nama="Admin SMPN 1" --admin-email=admin@smpn1contoh.sch.id
   ```

   Password admin ditampilkan sekali. Sekolahnya terbuka di `smpn1contoh.siakad.id`. Admin sekolah itu lalu mengisi Identitas Sekolah, tingkat, kurikulum, guru, kelas, mapel dan siswa seperti biasa.

Sekolah yang punya domain sendiri: isi **Domain sendiri** di halaman pengelola (misalnya `siakad.smpn1contoh.sch.id`) dan arahkan DNS-nya ke server.
