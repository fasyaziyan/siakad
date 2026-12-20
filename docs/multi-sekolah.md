# Siakad untuk banyak sekolah

Siakad dipakai banyak sekolah dalam **satu aplikasi dan satu database**. Setiap tabel data sekolah punya kolom `sekolah_id`, dan setiap query disaring ke sekolah yang sedang dibuka.

## Cara kerjanya

- **Tabel `sekolah`**: identitas tiap sekolah (nama, NPSN, jenjang, naungan, kop dan penanda tangan rapor) dan alamat yang membukanya (`slug` untuk subdomain, atau `domain` sendiri).
- **`sekolah_id` di 15 tabel**: `users`, `guru`, `siswa`, `kurikulum`, `tingkat`, `kelas`, `mapel`, `detail_kelas`, `detail_guru`, `kkm`, `rapot`, `detnilai`, `jadwal`, `riwayat_kelas`, `log_kunci_rapot`. Kolomnya wajib diisi dan foreign key ke `sekolah`.
- **Sekolah dari alamat** (`App\Http\Middleware\TentukanSekolah`, jalan sebelum login dan route model binding):
  1. subdomain `{slug}.{SIAKAD_DOMAIN}`, misalnya `mtsalfajar.siakad.id`;
  2. domain sekolah sendiri (kolom `sekolah.domain`);
  3. `SIAKAD_SEKOLAH_BAWAAN`;
  4. kalau baru ada satu sekolah, sekolah itu.

  Alamat yang tidak cocok membalas 404, sekolah yang dinonaktifkan 403.
- **Saringan otomatis** (`App\Models\Concerns\MilikSekolah`): semua query model, termasuk login, route model binding dan relasi, hanya membaca data sekolah yang dibuka. Data sekolah lain jadi 404. Baris baru otomatis mendapat `sekolah_id` sekolah itu.
- **Form** hanya menerima kelas, guru, tingkat dan semester milik sekolah itu (`SekolahAktif::exists()`).
- **Email login** admin dan guru unik per sekolah, jadi sekolah lain boleh memakai email yang sama.
- **KKM dan jadwal input nilai** per sekolah.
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

## Deploy ke server MTs Al Fajar (data yang sedang dipakai)

Ada dua migration: `2026_12_24_000000_create_sekolah_dan_sekolah_id` dan `2026_12_25_000000_id_internal_siswa_guru`. Yang pertama membuat sekolah pertama, **MTs Al Fajar Kandat** (slug `mtsalfajar`), dengan identitas yang selama ini ditulis di kode, lalu mengisi `sekolah_id` semua baris dengan sekolah itu. Tidak ada baris yang dihapus atau diubah selain kolom baru. Yang kedua mengganti nama kolom `nisn`/`nip` jadi ID internal dan menyalin NISN dan NIP ke kolom datanya. Keduanya dicoba di SQLite, MySQL 8.0 dan MariaDB 10.11 (CI), termasuk rollback.

1. **Backup database dulu.** Ini data nilai dan rapor yang sedang dipakai.

   ```bash
   mysqldump --single-transaction --routines --triggers -u USER -p NAMA_DATABASE > siakad-sebelum-multi-sekolah-$(date +%F).sql
   ls -lh siakad-sebelum-multi-sekolah-*.sql   # pastikan ukurannya wajar, bukan 0
   grep -c "CREATE TABLE" siakad-sebelum-multi-sekolah-*.sql
   ```

   Simpan salinannya di luar server (laptop atau Google Drive).

2. Tutup aplikasi sementara: `php artisan down`.
3. Ambil kode baru dan pasang paketnya: `git pull`, lalu `composer install --no-dev --optimize-autoloader`.
4. Jalankan migration: `php artisan migrate --force`. Harus muncul `2026_12_24_000000_create_sekolah_dan_sekolah_id ... DONE` dan `2026_12_25_000000_id_internal_siswa_guru ... DONE` (yang belum pernah jalan saja).
5. Bersihkan cache: `php artisan optimize:clear` (atau `php artisan config:cache` dan `php artisan view:cache` kalau biasa memakai cache).
6. Cek hasilnya: `php artisan siakad:sekolah`. Harus ada satu sekolah, MTs Al Fajar Kandat, dengan jumlah guru dan siswa aktif yang sama seperti sebelumnya.
7. Buka lagi: `php artisan up`. Login sebagai admin, buka **Pengaturan → Identitas Sekolah** dan cek isinya, lalu cetak satu rapor dan bandingkan kopnya. Perubahan yang terlihat hanya jabatan penanda tangan: **Kepala Madrasah** (dulu Kepala Sekolah).

`SIAKAD_DOMAIN` dan `SIAKAD_SEKOLAH_BAWAAN` belum perlu diisi selama hanya ada satu sekolah: semua alamat membuka MTs Al Fajar.

**Kalau ada masalah:** `php artisan migrate:rollback --step=2` mengembalikan nama kolom NISN/NIP dan menghapus tabel `sekolah` dan kolom `sekolah_id` tanpa menghapus data lain, lalu kembali ke kode sebelumnya. Rollback ini hanya aman **sebelum** ada sekolah kedua (data semua sekolah akan bercampur) dan sebelum ada siswa atau guru baru atau NISN/NIP yang dikoreksi; migration ID internal menolak rollback kalau sudah ada. Kalau ragu, pulihkan dari backup: `mysql -u USER -p NAMA_DATABASE < siakad-sebelum-multi-sekolah-TANGGAL.sql`.

## Menambah sekolah kedua

1. Siapkan domain, misalnya `siakad.id`, dengan DNS wildcard `*.siakad.id` ke server, dan virtual host web server untuk `*.siakad.id` (sertifikat HTTPS wildcard).
2. Di `.env`:

   ```
   SIAKAD_DOMAIN=siakad.id
   SIAKAD_SEKOLAH_BAWAAN=mtsalfajar
   ```

   `SIAKAD_SEKOLAH_BAWAAN` menjaga alamat lama MTs Al Fajar tetap terbuka. Biarkan `SESSION_DOMAIN` kosong, supaya sesi login tiap subdomain terpisah. Lalu `php artisan config:cache`.
3. Buat sekolahnya:

   ```bash
   php artisan siakad:sekolah-baru --nama="SMP Negeri 1 Contoh" --slug=smpn1contoh --jenjang=smp --naungan=kemendikdasmen \
       --admin-nama="Admin SMPN 1" --admin-email=admin@smpn1contoh.sch.id
   ```

   Password admin ditampilkan sekali. Sekolahnya terbuka di `smpn1contoh.siakad.id`. Admin sekolah itu lalu mengisi Identitas Sekolah, tingkat, kurikulum, guru, kelas, mapel dan siswa seperti biasa.

Sekolah yang punya domain sendiri: isi kolom `domain` sekolah itu (misalnya `siakad.smpn1contoh.sch.id`) dan arahkan DNS-nya ke server.

## Belum ada (tahap 1 berikutnya)

- Halaman super admin (daftar sekolah, aktifkan atau hentikan, masuk sebagai admin sekolah). Sementara lewat `php artisan siakad:sekolah` dan `siakad:sekolah-baru`.
- Pengaturan modul, komponen dan template rapor per sekolah.
