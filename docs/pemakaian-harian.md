# Pemakaian harian: modul sekolah dan presensi harian

Tahap 4 roadmap produk. Fitur di sini berupa **modul**: setiap sekolah menyalakan sendiri yang dipakainya di **Pengaturan → Modul** (`/pengaturan-modul`, admin). Semua modul bawaannya mati, jadi sekolah yang sudah berjalan tidak berubah sampai admin menyalakannya. Modul yang mati tidak muncul di menu, halamannya membalas 404, dan datanya tetap tersimpan.

Modul disimpan di `sekolah.pengaturan['modul']` (`App\Support\ModulSekolah`). Route modul memakai middleware `modul:nama`.

## Presensi harian

Bagian 1 tahap 4. Menggantikan angka sakit, izin dan alpa yang diketik wali di rapot dan lembar absen kosong.

- **Presensi Harian** (`/presensi`): daftar kelas yang boleh diisi akun itu dengan status hari ini (berapa siswa sudah diisi, berapa tidak hadir). Tanggal bisa dipilih.
- **Isi satu kelas** (`/presensi/kelas/{kelas}?tanggal=`): tiap siswa aktif dengan pilihan H, S, I, A dan keterangan. Siswa yang belum diisi awalnya hadir, jadi biasanya cukup menandai yang tidak hadir lalu simpan. Bisa diubah lagi di hari yang sama, dan presensi satu tanggal bisa dihapus (misalnya hari libur yang terisi). Dibuat supaya enak dipakai dari HP.
- **Rekap bulanan** (`/presensi/kelas/{kelas}/rekap?bulan=YYYY-MM`): tabel siswa × tanggal yang sudah diisi, dengan jumlah H, S, I, A di bulan itu.
- **Yang boleh mengisi:** admin (semua kelas), wali kelas (kelasnya), dan **guru piket** yang dipilih admin di halaman Presensi Harian (semua kelas). Guru lain mendapat 403. Presensi tidak bergantung pada jadwal input nilai.
- **Tanggal:** tidak boleh di masa depan, dan tidak sebelum semester kelas itu tercatat dimulai (riwayat kelas), supaya presensi tidak masuk ke semester yang salah. Presensi yang sudah tercatat di semester lain tidak bisa diubah dari kelas sekarang.
- **Rapot dikunci:** siswa yang rapotnya sudah dikunci dilewati.
- **Ke rapor:** setiap kali presensi disimpan atau dihapus, jumlah sakit, izin dan alpa siswa di semester itu ditulis ke `rapot`. Rapor, cetak, leger, cek kelengkapan dan daftar siswa perlu perhatian tetap membaca `rapot` seperti dulu.
- **Wali kelas:** selama modul nyala, kotak sakit, izin dan alfa di halaman rapot siswa tidak bisa diketik lagi, dengan keterangan "dihitung dari presensi harian". Koreksi rapot lama oleh admin (setelah kunci dibuka) tetap bisa mengubah angkanya.
- **Siswa:** menu **Presensi** (`/presensi-saya`) berisi jumlah hadir, sakit, izin dan alpa semester ini, dan daftar hari tidak hadir dengan keterangannya.

**Sebaiknya dinyalakan di awal semester.** Begitu presensi satu kelas mulai diisi, angka sakit, izin dan alpa yang sudah diketik wali di semester itu diganti hitungan presensi (yang baru berisi hari-hari sejak presensi dipakai). Semester yang sudah lewat tidak tersentuh.

Lembar absen kosong (Kelas → Absen) tetap ada untuk sekolah yang belum memakai presensi harian.

Tabel baru: `presensi` (id_siswa, id_kelas, id_kuri, tanggal, status H/S/I/A, keterangan, oleh; unik per siswa per tanggal).

### Deploy

Migration: `2027_01_04_000000_create_presensi` (hanya membuat tabel baru, tidak mengubah data lama).

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Modul presensi masih mati. Nyalakan di Pengaturan → Modul kalau sekolah mau memakainya, lalu pilih guru piket di halaman Presensi Harian kalau perlu.

Rollback: matikan modul dulu, lalu `php artisan migrate:rollback --step=1` menghapus tabel `presensi`. Angka ketidakhadiran yang sudah ditulis ke rapot tetap ada.

## Pengumuman dan agenda

Bagian 2 tahap 4, modul **Pengumuman dan agenda**.

- **Pengumuman** (`/pengumuman`, admin): tulis, ubah dan hapus pengumuman. Isiannya judul, isi (teks biasa, baris baru tetap), sasaran (guru, siswa, orang tua; minimal satu), kelas (kosong: semua kelas; diisi: siswa dan orang tua kelas itu saja, guru tetap membacanya kalau sasarannya guru), tampil mulai dan sampai (kosong: terus tampil), tanggal kegiatan, dan tanda penting (selalu di urutan teratas).
- **Agenda:** pengumuman dengan tanggal kegiatan yang belum lewat, terdekat dulu. Ini pengganti kalender akademik sederhana.
- **Guru dan siswa** membaca di menu **Pengumuman** (`/papan-pengumuman`) dan di dashboard (5 pengumuman terbaru dan agenda). Pengumuman yang bukan untuk mereka, sudah lewat, atau belum mulai tampil membalas 404.
- **Dashboard siswa** juga menampilkan kehadiran semester ini kalau modul presensi nyala. Grafik rata-rata kelas per mapel tetap ada.
- Sasaran orang tua sudah bisa dipilih; orang tua membacanya setelah bagian akun orang tua.

Tabel baru: `pengumuman`.

### Deploy

Migration: `2027_01_05_000000_create_pengumuman` (hanya tabel baru).

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Nyalakan modul Pengumuman dan agenda di Pengaturan → Modul kalau sekolah mau memakainya.

Rollback: matikan modul, lalu `php artisan migrate:rollback --step=1`.

## Akun orang tua

Bagian 3 tahap 4, modul **Akun orang tua**.

- **Login dengan nomor HP.** Di sekolah yang menyalakan modul ini, form login juga menerima nomor HP orang tua. Nomor dibakukan dulu: "+62 812-3456-7890", "6281234567890" dan "0812 3456 7890" sama dengan "081234567890". Nomor HP unik per sekolah. Urutan pengecekan tanpa @: NISN siswa, NIP guru, lalu nomor HP orang tua.
- **Satu akun untuk beberapa anak.** Tabel `orang_tua_siswa` menautkan akun ke anaknya.
- **Akun Orang Tua** (`/orang-tua`, admin, menu Siswa & kelas): daftar akun dengan anaknya dan login terakhir, pencarian nama, nomor HP atau nama anak.
  - **Buat akun dari data siswa:** satu akun untuk setiap nomor HP orang tua di data siswa aktif (`siswa.telepon_ortu`), jadi kakak beradik dengan nomor yang sama masuk ke satu akun. Nama akun dari nama ibu, lalu nama ayah. Nomor yang sudah punya akun hanya ditautkan ke anaknya. Siswa yang nomornya kosong atau bukan nomor HP dilewati dan ditampilkan jumlahnya. Bisa dijalankan lagi kapan saja tanpa membuat akun ganda.
  - Password awal acak, wajib diganti saat login pertama. Daftar password akun baru tampil sekali dan bisa diunduh sebagai Excel satu kali (30 menit, terenkripsi di cache).
  - Tambah satu akun, ubah nama, nomor HP, anak dan status aktif, buat password baru, hapus akun.
- **Halaman orang tua** (`/ortu`): anak-anaknya yang masih aktif, pengumuman untuk orang tua (kalau modul pengumuman nyala, hanya untuk semua kelas atau kelas anaknya) dan agenda. Per anak (`/ortu/anak/{siswa}`): rapor yang sudah diterbitkan sekolah (lihat dan cetak PDF), dan presensi semester ini kalau modul presensi nyala. Anak yang tidak tertaut dan rapor yang belum terbit tidak bisa dibuka. Anak yang sudah lulus atau keluar hanya bisa dibuka rapornya, selama masa akses di Pengaturan Rapor (lihat rapor.md).
- Orang tua bisa mengganti password sendiri. Halaman peran lain mengarahkan orang tua ke login.

Tabel baru: `orang_tua` (nama, telepon, password, harus_ganti_password, aktif, terakhir_login_at) dan `orang_tua_siswa`.

### Deploy

Migration: `2027_01_06_000000_create_orang_tua` (hanya tabel baru). Guard baru `ortu` ada di `config/auth.php`.

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Nyalakan modul Akun orang tua di Pengaturan → Modul, buka Siswa & kelas → Akun Orang Tua, cek jumlah siswa yang nomor HP orang tuanya belum ada, lalu tekan Buat akun dan unduh daftar passwordnya.

Rollback: matikan modul, lalu `php artisan migrate:rollback --step=1`.
