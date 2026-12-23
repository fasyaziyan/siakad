# Data sekolah: persiapan sekolah baru, mata pelajaran, penugasan mengajar, kelengkapan data dan impor Excel

Bagian dari tahap 2 (onboarding dan data). Lihat juga [multi-sekolah.md](multi-sekolah.md).

## Persiapan sekolah baru

**Pengaturan → Persiapan Sekolah** (`/persiapan`) menampilkan delapan langkah menyiapkan sekolah, dengan status yang dihitung dari datanya: identitas sekolah, tingkat kelas, tahun ajaran dan semester, mata pelajaran, guru, kelas dan wali kelas, siswa, serta mapel dan guru tiap kelas. Tiap langkah punya tombol ke halaman yang dipakai; langkah berikutnya diberi garis. Selama belum lengkap, dashboard admin menampilkan kemajuannya.

Dua langkah bisa diisi otomatis:

- **Buat tingkat** sesuai jenjang: I sampai VI (SD/MI), VII sampai IX (SMP/MTs), X sampai XII (SMA/MA, SMK/MAK). Tingkat yang sudah ada dilewati.
- **Isi mata pelajaran bawaan** (struktur Kurikulum Merdeka) sesuai jenjang dan naungan. Madrasah mendapat Al-Qur'an Hadis, Akidah Akhlak, Fikih, SKI dan Bahasa Arab; sekolah lain Pendidikan Agama dan Budi Pekerti. Daftar umumnya: SD (Pendidikan Pancasila, Bahasa Indonesia, Matematika, IPAS, Bahasa Inggris, PJOK, Seni Budaya), SMP (ditambah IPA, IPS, Informatika, Prakarya), SMA (Fisika, Kimia, Biologi, Sejarah, Geografi, Ekonomi, Sosiologi), SMK (umum saja; mapel kejuruan ditambah sendiri). Semuanya ditambah Bahasa Daerah sebagai muatan lokal. Mata pelajaran yang namanya sudah ada di katalog dilewati. Ini hanya usulan awal yang bisa diubah, dinonaktifkan atau dihapus admin.

Sekolah baru dari halaman pengelola mulai dari langkah 1 setelah admin pertamanya login dan mengganti password.

## Mata pelajaran (katalog) dan penugasan mengajar

- **Guru & pelajaran → Mata Pelajaran** (`/mata-pelajaran`): katalog mata pelajaran sekolah. Tiap baris punya kode singkat (misalnya `MTK`), nama, kelompok (Umum, Agama, Muatan lokal, Pilihan) dan urutan di rapor. Kode dan nama unik per sekolah; kode boleh dikosongkan dan dibuat otomatis dari nama. Mata pelajaran yang tidak diajarkan lagi dinonaktifkan; yang masih dipakai kelas tidak bisa dihapus.
- **Guru & pelajaran → Penugasan Mengajar** (`/mapel`): mata pelajaran di tiap kelas dengan gurunya. Satu mata pelajaran hanya sekali di satu kelas. Tombol kelas di bagian **Atur per kelas** (atau ikon buku di daftar Kelas) membuka satu halaman untuk satu kelas: centang mapel yang diajarkan dan pilih gurunya, lalu Simpan. Mapel yang tidak dicentang lagi dinonaktifkan kalau sudah punya nilai, dan dihapus kalau belum. **Salin dari kelas** mengisi centang dan guru dari kelas lain (belum tersimpan sampai Simpan ditekan).
- Nama mapel di kelas selalu sama dengan nama di katalog. Mengganti nama di katalog mengganti nama di semua kelas; rapor yang sudah dikunci tetap memakai nama yang disalin saat dikunci.
- Rapor menampilkan kode mata pelajaran (dulu ID mapel) dan mengurutkan mapel menurut urutan katalog.
- Mapel baru mendapat ID ULID. Mapel lama tetap memakai ID `MPL-…`.
- Guru yang mengajar mapel di semester lalu tetap tercatat di rapor yang sudah dikunci (`detnilai.snapshot_nip_guru`), jadi mengganti guru untuk semester baru tidak mengubah riwayat.

## Kelengkapan data siswa dan guru

- **Siswa**: NIS (unik per sekolah, boleh kosong), NIK (16 angka, disimpan terenkripsi dengan `APP_KEY` karena data pribadi anak), tanggal masuk, dan HP orang tua/wali. NISN sekarang harus tepat 10 angka (aturan lama `min:10` hanya mengecek nilainya minimal 10). Siswa lama yang NISN-nya bukan 10 angka harus dikoreksi saat datanya diubah.
- **Guru**: NUPTK (16 angka, unik per sekolah, boleh kosong). NIP sekarang boleh kosong untuk guru honorer; guru tanpa NIP login dengan email.
- **Daftar siswa dan guru**: pilihan **Data** menyaring siswa atau guru aktif yang datanya belum lengkap (NISN bukan 10 angka, NIS, NIK, HP orang tua atau tanggal masuk kosong; NIP atau NUPTK kosong), dengan jumlahnya.
- Mengubah data siswa tanpa memilih foto baru tidak lagi mengganti fotonya dengan foto bawaan.
- NIK tidak ditampilkan di profil dan tidak ikut di data JSON daftar siswa. Jangan ganti `APP_KEY` di server tanpa memindahkan kunci lama ke `APP_PREVIOUS_KEYS`, karena NIK yang sudah tersimpan tidak bisa dibaca lagi.
- `SIAKAD_CEK_DNS_EMAIL=false` mematikan cek DNS email guru (untuk server tanpa akses DNS keluar).

## Impor guru dan siswa dari Excel

- **Impor Excel** (`/impor`, dari tombol di halaman Siswa dan Guru, atau di Pengaturan): unduh template guru atau siswa (.xlsx), isi, lalu unggah. Siakad menampilkan pratinjau: jumlah baris, yang siap disimpan, dan kesalahan per baris (aturan sama dengan form tambah, ditambah NISN, NIS, email, NIP dan NUPTK yang dobel di dalam file). Hanya baris tanpa kesalahan yang disimpan setelah admin menekan Simpan.
- Kolom template: siswa (NISN, Nama, Jenis Kelamin, Tempat dan Tanggal Lahir, Agama, Alamat, Telepon, Nama Ayah, Nama Ibu, Kelas, lalu yang boleh kosong: NIS, NIK, Tanggal Masuk, HP Orang Tua, Email) dan guru (Nama, Jenis Kelamin, Tempat dan Tanggal Lahir, Agama, Pendidikan, Alamat, Telepon, Email, lalu NIP dan NUPTK). Sheet **Petunjuk** di template menjelaskan isinya.
- Kolom **Kelas** diisi tingkat dan nama kelas seperti di siakad (`VII A`; spasi, tanda minus dan huruf besar/kecil diabaikan). Kelasnya harus sudah dibuat dan aktif.
- Jenis kelamin boleh `L`/`P` atau `Laki-laki`/`Perempuan`. Tanggal boleh sel tanggal Excel atau teks seperti `01-05-2013`, `01/05/2013` atau `2013-05-01`.
- Semua kolom template berformat teks. Kalau NISN diketik sebagai angka dan nol di depannya hilang, siakad menambahkannya lagi. NIK dan NIP yang terlanjur dibulatkan Excel (angka lebih dari 15 digit) ditolak dengan pesan untuk mengubah format kolom ke Teks.
- Paling banyak 1000 baris dan 2 MB per file; hanya sheet pertama yang dibaca.
- Akun baru mendapat password acak dan wajib menggantinya saat login pertama. Setelah impor, admin mengunduh **daftar password awal** (Excel: nama, kelas, login, password). Daftar ini hanya bisa diunduh sekali dan hilang setelah 30 menit; kalau hilang, buat password baru per akun dari halaman ubah.
- Hasil baca file dan daftar password disimpan sementara di cache Laravel (terenkripsi, 30 menit), terikat ke sekolah dan admin yang mengunggah.
- Paket baru: `openspout/openspout` (baca dan tulis .xlsx). Butuh ekstensi PHP `zip`, `xmlreader` dan `dom` di server.

## Deploy

Migration: `2026_12_28_000000_create_mata_pelajaran` dan `2026_12_29_000000_kelengkapan_data_siswa_guru` (hanya menambah kolom kosong dan index unik NIS dan NUPTK per sekolah). Yang pertama membuat tabel `mata_pelajaran` dan kolom `mapel.id_mata_pelajaran`, lalu memindahkan mapel yang sudah ada ke katalog: mapel dengan nama yang sama di satu sekolah (huruf besar/kecil, spasi dan tanda baca diabaikan, jadi `Al-Qur'an Hadis` dan `Al Quran Hadis` jadi satu) menjadi satu mata pelajaran, dengan ejaan yang paling sering dipakai. Kode, kelompok dan urutan ditebak dari nama. Tidak ada mapel, nilai atau rapor yang dihapus.

1. Backup database (`mysqldump`, seperti di multi-sekolah.md).
2. Cek ekstensi PHP untuk impor Excel: `php -m | grep -E "^(zip|xmlreader|dom)$"` harus menampilkan ketiganya. Kalau `zip` belum ada, pasang dulu (misalnya `sudo apt install php8.3-zip`, lalu restart PHP-FPM).
3. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`.
4. `php artisan migrate --force`, lalu `php artisan optimize:clear`.
5. `php artisan up`. Login sebagai admin, buka **Mata Pelajaran**, dan rapikan kode, kelompok dan urutannya. Cek juga apakah ada dua mata pelajaran yang sebenarnya sama tapi ditulis berbeda (misalnya `IPA` dan `Ilmu Pengetahuan Alam`); kalau ada, pindahkan mapel di kelasnya ke salah satu lewat Penugasan Mengajar (ubah mapel), lalu nonaktifkan atau hapus yang lain.

Rollback: `php artisan migrate:rollback --step=2` menghapus kolom data baru, lalu katalog dan kolomnya. Nama mapel yang sudah disamakan ejaannya tidak dikembalikan.
