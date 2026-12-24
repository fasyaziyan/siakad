# Tes otomatis siakad

Jalankan semua tes:

```
php artisan test
```

atau `composer test` (membersihkan cache config dulu). Satu file saja: `php artisan test tests/Feature/CetakPdfTest.php`.

Tes memakai SQLite in-memory (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL kamu dan tidak butuh `.env`. Yang dibutuhkan hanya PHP 8.3+ dengan ekstensi `pdo_sqlite`, lalu `composer install`.

## CI

GitHub Actions (`.github/workflows/tests.yml`) menjalankan semua tes otomatis di tiap push ke `master` dan tiap PR ke `master`: sekali di SQLite, sekali di MySQL 8.0 dan sekali di MariaDB 10.11. Job MySQL/MariaDB juga menjalankan `php artisan migrate` di database kosong dulu sebelum tes, lalu langkah `Migrasi data lama ke sekolah pertama`: database dengan skema dan data lama (tanpa `sekolah_id`) dimigrasi, dicek dengan `.github/scripts/cek-migrasi-sekolah.php`, di-rollback dan dimigrasi lagi. Tes yang memunculkan warning PHP dihitung gagal (`--fail-on-warning`). Job `Aset frontend (Vite)` menjalankan `npm ci` dan `npm run build`, lalu gagal kalau hasilnya berbeda dengan `public/build` yang di-commit. Bisa juga dijalankan manual dari tab Actions (Run workflow).

## Data tes

Halaman dites tanpa membaca manifest Vite (`withoutVite()` di `tests/TestCase.php`), kecuali di `AsetViteTest`.

Jam tes dibekukan pukul 10.00 WIB (03.00 UTC) hari ini di `tests/TestCase.php`, supaya `today()` di tes sama dengan tanggal sekolah kapan pun tes dijalankan. Tes yang butuh jam lain memakai `travelTo()`.

Siswa dan guru contoh punya ID internal (`SISWA_1`, `GURU_WALI`, ...) yang sengaja berbeda dari NISN/NIP-nya (`NISN_1`, `NIP_WALI`, ...), supaya kode yang memakai NISN sebagai kunci ketahuan. Data contoh milik satu sekolah, MTs Al Fajar Kandat (slug `mtsalfajar`), yang juga jadi sekolah aktif selama tes dan sekolah yang dibuka request ke `localhost`. Insert lewat `DB::table()` di tes mengisi `'sekolah_id' => $this->sekolahId()` sendiri. Tes multi sekolah menambah sekolah kedua lewat `tests/Concerns/SeedsSekolahLain.php` (`smpn1.siakad.test`).

Setiap tes mulai dari database kosong, lalu diisi data contoh dari `tests/Concerns/SeedsSiakadData.php`:

- admin `admin@siakad.test`
- wali kelas `wali@siakad.test` (wali kelas VII-A, mengajar Matematika)
- guru `guru@siakad.test` (mengajar Bahasa Indonesia)
- siswa `budi@siakad.test` dan `siti@siakad.test` di kelas VII-A, kurikulum 2026/2027 Ganjil

Semua password-nya `password`.

Skema dibuat dari migration di `database/migrations` (trait `RefreshDatabase`), jadi setiap kali tes jalan, migration juga ikut dibuktikan bisa jalan di database kosong.

Tes juga bisa dijalankan di MySQL/MariaDB, dengan database kosong khusus tes (isinya dihapus):

```
DB_CONNECTION=mysql DB_DATABASE=siakad_test DB_USERNAME=... DB_PASSWORD=... php artisan test
```

## Yang dites

| File | Isi |
|---|---|
| `AuthTest` | Login admin, guru, wali kelas dan siswa, password salah, tamu diarahkan ke login, logout |
| `FormAdminTest` | Form admin: nama dan password wajib, password minimal 8 karakter, akun sendiri tidak bisa dihapus, admin lain bisa |
| `HalamanTest` | Halaman utama tiap role terbuka (200), plus isi rapot siswa dan daftar siswa perlu perhatian |
| `DataTablesTest` | Semua endpoint ajax DataTables membalas JSON dengan jumlah baris yang benar |
| `CetakPdfTest` | 3 PDF: rapot oleh siswa, rapot oleh wali kelas, absensi kelas |
| `NilaiRapotTest` | Guru simpan nilai, wali simpan catatan rapot, admin mengatur kriteria bawaan, kriteria per mata pelajaran dan batas predikat (dan validasinya), total dan rata-rata rapot |
| `UpdateStatusJadwalTest` | Perintah `update:status` dan jadwalnya tiap menit |
| `HakAksesTest` | Tiap role hanya bisa membuka menunya sendiri (role lain 403): siswa dan guru tidak bisa membuka menu admin, guru hanya mengisi nilai mapelnya sendiri, wali kelas hanya membuka siswa kelasnya, input nilai dan catatan rapot ditolak saat jadwal tidak aktif |
| `ModulLamaTest` | URL modul lama yang sudah dihapus (`/rapot/create`, `/coba`, `/spp`, halaman Laravel UI, `/api/user`, dst.) membalas 404, paket `laravel/ui` dan Livewire tidak terpasang, kolom `level` dan `rapot.n_tik` sudah dihapus, migration berhenti kalau `n_tik` masih berisi nilai |
| `FotoDanPasswordTest` | Input `oldfoto` tidak bisa menghapus file lain, `default.png` tidak ikut terhapus, password awal akun baru acak, perintah `siakad:password-default` |
| `MigrasiTest` | Baseline membuat semua tabel, tidak mengubah tabel yang sudah ada dan tidak menghapus apa pun saat rollback; unique index menolak nilai dan rapot ganda; migration unique berhenti kalau masih ada baris ganda |
| `BarisGandaTest` | Perintah `siakad:baris-ganda`: menampilkan baris ganda, `--hapus` menyisakan baris yang terakhir diubah dan menyimpan salinan JSON, bisa dibatalkan |
| `FormDataMasterTest` | Form data master yang belum dites di file lain. Ubah guru, siswa, kelas, tingkat, mapel dan admin dikirim seperti browser (isian dari halamannya, yang `disabled` tidak ikut) dan ID-nya tidak berubah; tambah guru, kelas (lebih dari dua per tingkat, nama kembar ditolak), tingkat (pilihan menurut jenjang sekolah) dan kurikulum; isian yang ditolak; hapus kelas dan tingkat yang tidak dipakai, admin lain dan jadwal input nilai |
| `RelasiModelTest` | Relasi `hasMany` di Guru, Kelas, Kurikulum dan Siswa (dulu salah ketik `hashMany`) |
| `RiwayatRapotTest` | Rapot semester lalu tetap terbuka setelah siswa naik kelas atau kurikulum kelas diganti (siswa, wali kelas dan admin), header dan nama PDF memakai kelas dan semester rapot itu, membuka rapot lama tidak membuat baris kosong, semester lalu hanya bisa dilihat |
| `RiwayatKelasTest` | Tabel `riwayat_kelas`, pencatatan otomatis saat siswa dibuat, pindah kelas atau kurikulum kelas diganti, dan perintah `siakad:riwayat` (laporan, isi, konflik, baris rapot kosong, aman dijalankan ulang) |
| `KunciRapotTest` | Tutup semester mengunci rapot (label, nama mapel dan kriteria tiap mapel dibekukan; rapot lama memakai `rapot.kkm`) dan memindahkan kelas ke semester baru, nilai dan catatan rapot yang dikunci ditolak, admin buka kunci dengan alasan lalu koreksi dan kunci lagi, kenaikan kelas, pindah kelas di semester yang sama, edit siswa tidak mengubah kelas, edit kelas tidak bisa ganti semester kalau sudah ada nilai, perintah `siakad:kunci-rapot` |
| `LulusKeluarTest` | Admin mencatat siswa lulus atau keluar (per siswa atau Lulus di kenaikan kelas), rapot semester berjalan yang berisi dikunci dan yang kosong dihapus dari riwayat, siswa lulus/keluar hilang dari daftar kelas, input nilai, daftar siswa perlu perhatian dan tutup semester, tidak bisa login dan sesinya ditutup, rapotnya tetap dibuka admin dan wali kelas terakhirnya, filter status di daftar siswa, batalkan (aktifkan lagi) |
| `PenjagaDataTest` | Mapel yang sudah punya nilai tidak bisa dihapus (mapel tanpa nilai terhapus beserta baris kosongnya), kurikulum yang sudah dipakai tidak bisa diedit atau dihapus, edit mapel dan kurikulum dari form tidak mengubah ID-nya, halaman nilai per mapel hanya semester sekarang, perintah `siakad:rapot-kosong` (laporan, ekspor CSV lalu hapus, baris berisi atau bernilai tidak disentuh) |
| `EksporExcelAmanTest` | Teks di file Excel (leger, daftar password, templat dan hasil impor) selalu ditulis sebagai teks: nama yang diawali `=` tidak jadi rumus |
| `SesiAkunTest` | Orang tua nonaktif dikeluarkan dari sesinya, sesi lama keluar setelah password dibuat ulang admin, ganti password sendiri tetap login, sesi lama tanpa sidik tidak dikeluarkan saat deploy |
| `JadwalInputNilaiTest` | Form jadwal input nilai divalidasi (wajib, selesai setelah mulai), tanggal dari pemilih tanggal disimpan `Y-m-d H:i:s`, jadwal terbuka saat tanggal mulai tiba dan tertutup setelah tanggal selesai tanpa menunggu cron, jadwal yang ditutup admin tetap tertutup, admin membuka jadwal lebih awal |
| `PerhatianGuruTest` | Siswa perlu perhatian di dashboard guru: wali kelas melihat semua mapel kelasnya, guru pengajar hanya mapel yang dia ajar di kelas itu, guru lain 403 dan kelasnya tidak ada di pilihan, mapel nonaktif tidak lagi memberi akses |
| `PerformaTest` | Jumlah query dashboard, siswa perlu perhatian, rata-rata siswa dan input nilai tidak bertambah per kelas/siswa/mapel; DataTables hanya memuat satu halaman dari database; urutan, pencarian dan paging DataTables serta isi dan urutan daftar siswa perlu perhatian; baris nilai yang kurang dibuat tanpa mengubah nilai; index `siswa.id_kelas` |
| `InputNilaiTest` | Form input nilai guru: kotak angka 0-100, tanda nilai di bawah kriteria mata pelajaran dan ringkasan di atas tabel, nilai di luar 0-100 atau bukan angka bulat ditolak per baris dengan isian lama tetap tampil, nilai kosong boleh, ringkasan setelah simpan |
| `IsolasiSekolahTest` | Data antar sekolah tidak bocor: semua route ber-ID dibuka admin, guru dan siswa sekolah A dengan ID sekolah B (404/403, data B tidak berubah), semua halaman dan daftar DataTables tidak menampilkan data B, login dan sesi dicari di sekolah yang dibuka (email sama di dua sekolah boleh), form tidak bisa menunjuk kelas/guru/semester sekolah lain, nilai dan catatan, tutup semester, kenaikan, pengaturan penilaian dan jadwal per sekolah, sekolah dari subdomain/domain/bawaan, setiap tabel ber-`sekolah_id` punya model yang disaring |
| `IdInternalTest` | Siswa dan guru baru mendapat ID internal (ULID) terpisah dari NISN/NIP, URL memakai ID internal, NISN unik per sekolah (sekolah lain boleh sama), NISN dan NIP bisa dikoreksi tanpa memutus nilai, rapor, kelas dan mapel, form kelas dan mapel memilih guru dengan ID internal, rollback ditolak kalau ID sudah berbeda dari NISN/NIP, migration menyalin NISN dan NIP dari kunci lama |
| `LoginDanPasswordTest` | Login dengan NISN (siswa tanpa email juga), NIP atau email, form lama dengan `email` tetap jalan, ID internal bukan kunci login, batas 5 kali salah per menit per akun, sesi diganti setelah login, guru nonaktif tidak bisa login dan dikeluarkan, logout hanya POST, ganti password semua peran dan validasinya, password baru dari admin wajib diganti sebelum membuka halaman lain, akun baru wajib ganti password, guru dan siswa tidak bisa membuat password akun lain |
| `HapusMasterTest` | Guru, siswa dan kelas yang masih dipakai tidak bisa dihapus (pesan berisi pemakaiannya, data dan foto tetap ada), yang tidak dipakai terhapus beserta fotonya, semua kolom yang menunjuk guru/siswa/kelas ikut diperiksa |
| `NonaktifMasterTest` | Guru, kelas dan mapel nonaktif: hilang dari pilihan form tapi tetap di form lamanya, tidak bisa dipilih lagi, guru yang masih wali/mengajar dan kelas yang masih punya siswa aktif tidak bisa dinonaktifkan, mapel nonaktif hilang dari daftar guru dan tidak bisa diisi tapi nilainya tetap di rapor, saringan Aktif/Nonaktif/Semua di daftar admin, dashboard tidak menghitung data nonaktif, hanya admin |
| `PengelolaTest` | Halaman pengelola (super admin): login sendiri dan dibatasi 5 kali salah, akun sekolah tidak bisa masuk, hanya di `SIAKAD_HOST_PENGELOLA`, angka pemakaian per sekolah, tambah sekolah dengan admin pertama, slug dan domain dicek, ubah alamat sekolah, hentikan dan aktifkan (403 di alamatnya), password admin baru (bukan admin sekolah lain), masuk sebagai admin dengan tautan sekali pakai (alasan wajib, kedaluwarsa, tidak berlaku di sekolah lain, spanduk, Selesai dan logout mencatat akhir), log, `siakad:pengelola` |
| `SekolahTest` | Identitas sekolah (menu, login, footer, kop dan penanda tangan rapor, absen) dari halaman Identitas Sekolah, validasinya, hanya admin; perintah `siakad:sekolah-baru` dan `siakad:sekolah`; `siakad:kunci-rapot` memakai kriteria sekolah masing-masing; migration memindahkan data lama ke sekolah pertama tanpa kehilangan baris (SQLite; di MySQL/MariaDB lewat langkah CI) |
| `TampilanSekolahTest` | Logo dan warna sekolah: unggah, ganti dan hapus logo (ditulis ulang sebagai PNG kecil), file yang ditolak, tampil di login, menu dan rapor, hanya admin, terhapus bersama data sekolah |
| `KriteriaPenilaianTest` | Kriteria bawaan dan predikat untuk sekolah yang belum mengatur, batas predikat sekolah, simpan pengaturan tanpa menghapus pengaturan lain, cetak dan halaman rapor memakai kriteria tiap mapel dan predikat, form mata pelajaran menyimpan kriteria, migration memindahkan KKM tiap sekolah ke pengaturan dan bisa dibatalkan (SQLite) |
| `RincianPenilaianTest` | Nilai akhir dari rata-rata tujuan pembelajaran dan sumatif akhir semester dengan bobot sekolah, deskripsi otomatis dari TP tertinggi dan terendah, mode tanpa TP (nilai akhir dan deskripsi langsung), tambah/ubah/hapus TP dan hitung ulang, deskripsi guru atau otomatis, validasi per kotak, batas 12 TP, hanya guru mapel saat jadwal aktif, tutup semester membekukan deskripsi, cetak rapor format Kurikulum Merdeka per kelompok, bobot di pengaturan penilaian |
| `EkstrakurikulerTest` | Admin menambah, mengubah, menonaktifkan ekstrakurikuler (nama unik, pembina aktif), yang sudah punya anggota tidak bisa dihapus, tambah anggota per kelas tanpa dobel, predikat dan keterangan, keluarkan anggota, guru pembina hanya saat jadwal aktif (bukan pembina dan siswa 403), rapor web dan cetak menampilkan ekstrakurikuler, tutup semester membekukan nama, anggota semester baru, kegiatan nonaktif |
| `KokurikulerTest` | Deskripsi otomatis dari capaian tertinggi dan terendah, Panca Cinta hanya untuk madrasah, admin menambah dan mengubah kegiatan (kelas dan dimensi wajib), koordinator mengisi capaian (dimensi lain diabaikan, kosong = dihapus), rapor web dan cetak (B. Kokurikuler), hanya koordinator saat jadwal aktif, siswa di luar kelas peserta diabaikan, tutup semester membekukan nama dan deskripsi, kegiatan yang sudah dinilai tidak bisa dihapus atau dipindah semester |
| `PengaturanRaporTest` | Bawaan sama dengan rapor sebelumnya (semua komponen, A4, tanpa kriteria dan predikat), admin mengubah komponen, kolom, kertas dan tempat, hanya admin, komponen yang dimatikan hilang dari halaman dan cetak rapor dengan huruf bagian bergeser, menyimpan catatan tidak menghapus isian komponen yang dimatikan, pengaturan milik sekolahnya sendiri |
| `RaporKelasTest` | Siswa hanya membuka rapor yang sudah diterbitkan (daftar, halaman, cetak), admin menerbitkan dengan tanggal dan membatalkan, tanggal rapor di atas tanda tangan, kelengkapan per siswa mengikuti komponen rapor, wali hanya kelas yang dia walikan, cetak satu kelas dalam satu PDF, leger Excel, migrasi menerbitkan rapor yang sudah ada |
| `AkhirSemesterTest` | Langkah Akhir Semester terbuka berurutan, semester berikutnya dibuat sekali, tutup semester ditolak selama input nilai dibuka, peringatan rapor belum lengkap (nama mapel dan pengisinya, wajib dicentang), kenaikan kelas menunggu setelah Genap ditutup |
| `NotifikasiOrtuTest`, `KeuanganSiswaTest` (tambahan) | Pengumuman mengabarkan orang tua sekali per akun, sesuai sasaran, jeda dan tanggal mulai; mengubah dan menghapusnya; pengingat tagihan lewat WhatsApp: nomor, isi pesan, log akses, dan tanpa nomor di sekolah demo |
| `ERaporTest` | Mengisi format nilai dari e-Rapor (contoh file tiruan): kolom tersembunyi dan rumus utuh, aturan T dan R, NISN dan TP yang tidak cocok, file salah, hak akses, dan tidak ada di madrasah |
| `MenuAdminTest` | Menu samping admin menurut pekerjaan dan modul, semua halaman di Pengaturan terbuka dan menandai menunya, tombol Impor Excel di halaman Siswa dan Guru |
| `PaketTest` | Paket langganan: Rapor hanya boleh modul pengumuman, tanpa paket atau teks lama semua modul boleh, pilihan modul kembali saat paket naik, admin tidak bisa menyalakan modul di luar paket, pengelola memilih paket dari daftar |
| `AsetViteTest` | Manifest Vite di `public/build` berisi semua entry dan filenya ada, semua halaman tiap role dan halaman login memuat aset Vite (bukan CDN atau salinan lama di `public/`), semua `<script>` di view bertipe `module` |
| `RupiahTest` (Unit) | Isian rupiah di form keuangan dan tabungan: titik ribuan, "Rp", sen nol (`150.000,00`) dibaca 150000; sen selain nol, titik ribuan salah tempat, minus dan huruf ditolak |

## Belum dites

Modul rapot lama (`RaportController`, `/rapot`, `/rapot/create*`, `/rapot/cetak`, `/rapot/nilaikurang`), `/coba`, `/mapel/json`, `/spp`, `/staff` dan `/users` sudah dihapus karena rusak dan tidak dipakai lagi. Rapot sekarang lewat menu nilai (admin), wali kelas dan siswa.

- Hapus tingkat yang masih dipakai kelas ditolak database dan berakhir error 500 (belum diperbaiki).

