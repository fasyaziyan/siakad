## Versi 1.5.0

Menu admin baru, halaman Akhir Semester, dan komunikasi dengan orang tua. Tidak ada migration.

**Menu admin**
- Menu dikelompokkan menurut pekerjaan: Siswa & kelas, Guru & pelajaran, Nilai & rapor, dan Keuangan. Tidak ada fitur yang dihapus dan alamat halaman lama tetap bisa dibuka.
- Halaman yang jarang diubah pindah ke satu halaman Pengaturan. Kurikulum sekarang tampil sebagai Tahun Ajaran.
- Tombol Impor Excel ada di halaman Siswa dan Guru.

**Akhir Semester (halaman baru)**
- Menutup input nilai, menerbitkan rapor, menyiapkan semester berikutnya, menutup semester dan kenaikan kelas ada di satu halaman berurutan.
- Rapor kelas yang belum lengkap tidak langsung terbit. Admin melihat apa yang kurang, lalu menyetujuinya dulu.
- Semester tidak bisa ditutup selama input nilai masih dibuka.

**Komunikasi orang tua**
- Pengumuman untuk orang tua memicu notifikasi 15 menit setelah disimpan, atau pukul 07.00 kalau mulai tampil di hari lain. Butuh modul Notifikasi orang tua.
- Tombol Ingatkan di menu Keuangan membuka WhatsApp di HP atau komputer petugas dengan rincian tagihan yang sudah terisi. Pesan baru terkirim setelah petugas menekan kirim, dan tanggal terakhir tombolnya ditekan ditampilkan.

**Keuangan**
- Laporan Penerimaan bisa diunduh ke Excel.
- Sekolah demo punya contoh tagihan, cicilan, tunggakan dan pembayaran SPP.

**Kelas dan tingkat**
- Jumlah kelas per tingkat tidak lagi dibatasi dua. Tingkat dipilih menurut jenjang sekolah.
- Dua kelas aktif di satu tingkat tidak bisa diberi nama yang sama saat menambah kelas.
- Form Ubah Kelas dan Ubah Tingkat bisa disimpan lagi. Dulu berakhir error.

**Data master dan admin**
- Guru, siswa dan kelas yang masih dipakai tidak bisa dihapus, dan pesannya menjelaskan alasannya. Dulu berakhir error, atau datanya terhapus sebagian.
- Password admin baru wajib diisi, minimal 8 karakter, dan admin tidak bisa menghapus akunnya sendiri.

## Versi 1.4.2

Perbaikan kecil. Tidak ada migration.

**Rapor**
- Sekolah demo sekarang punya catatan wali dan jumlah sakit, izin dan alpa di semua rapor, jadi Penerbitan Rapor menunjukkan kelas yang lengkap. Penyebabnya: baris rapot yang baru dibuat tidak bisa langsung diubah lagi; sekarang bisa.

**Jadwal input nilai**
- Dashboard guru menampilkan jadwal sebagai "21 Desember 2026, 11.00", bukan angka mentah.
- Jadwal sekolah demo dibuat dalam jam sekolah (WIB), seperti jadwal dari form.

**Input nilai**
- Tabel input nilai dengan tiga tujuan pembelajaran muat di layar laptop 1366 px, jadi kolom deskripsi tidak terpotong.

## Versi 1.4.1

Perbaikan dari audit versi 1.4.0. Tidak ada migration.

**Keuangan dan tabungan**
- Jumlah rupiah dengan sen nol, misalnya "150.000,00", sekarang terbaca Rp 150.000. Dulu terbaca Rp 15.000.000. Isian dengan sen selain nol atau titik ribuan yang salah tempat ditolak dan diminta diisi ulang.
- Pengingat tagihan untuk orang tua menghitung "Total yang belum dibayar" dari semua tagihan yang sudah berlaku, termasuk tunggakan lama yang hari itu tidak disebut.

**Guru**
- Daftar siswa perlu perhatian di dashboard guru hanya untuk kelas yang dia walikan (semua mapel) atau ajar (mapelnya saja). Guru lain tidak bisa membuka kelas itu.

**Jadwal input nilai**
- Form tambah jadwal diperiksa: judul dan tanggal wajib, tanggal selesai harus setelah tanggal mulai.
- Input nilai terbuka sendiri saat tanggal mulai tiba dan tertutup setelah tanggal selesai, tidak menunggu cron.
- Admin bisa membuka jadwal lebih awal lagi. Dulu tombol Ubah status untuk jadwal yang belum aktif selalu nonaktif.

**Akun dan sesi**
- Akun orang tua yang dinonaktifkan langsung keluar dari sesinya.
- Akun yang passwordnya dibuat ulang admin, atau diganti dari perangkat lain, keluar dari sesi lamanya dan diminta login lagi.

**Ekspor Excel**
- Nama yang diawali tanda "=" di leger dan daftar password tetap ditulis sebagai teks, tidak lagi jadi rumus Excel.

## Versi 1.4.0

**Notifikasi orang tua (modul baru)**
- Nyalakan di Pengaturan → Modul. Butuh modul Akun orang tua.
- Orang tua diberi tahu saat rapor anaknya terbit, 15 menit setelah diterbitkan. Kalau penerbitan dibatalkan dalam waktu itu, notifikasinya tidak sampai.
- Kalau modul presensi nyala, orang tua diberi tahu saat anaknya dicatat alpa. Alpa yang dikoreksi atau dihapus dalam 15 menit tidak dikabarkan.
- Kalau modul keuangan nyala, orang tua mendapat pengingat pukul 07.00 untuk tagihan yang baru terbit, jatuh tempo 3 hari lagi atau hari ini, dan yang lewat jatuh tempo.
- Notifikasi tampil di lonceng dan menu Notifikasi halaman orang tua. Orang tua bisa menyalakannya di HP (di iPhone setelah siakad ditambahkan ke Layar Utama) dan menerimanya lewat email yang dikonfirmasi sendiri, kalau penyedia siakad sudah mengaktifkannya.
- Orang tua memilih sendiri jenis notifikasi yang ingin diterima.

## Versi 1.3.0

**Bahasa**
- Pesan kesalahan form yang dulu masih berbahasa Inggris, misalnya "The nama may not be greater than 255 characters", sekarang berbahasa Indonesia.

**Rapor setelah lulus**
- Siswa yang lulus atau keluar, dan orang tuanya, masih bisa membuka dan mencetak rapor yang sudah terbit. Lamanya diatur di Pengaturan → Rapor: tidak bisa, 6 bulan, 1 tahun (bawaan), 2 tahun atau 3 tahun sejak tanggal lulus atau keluar.
- Selama itu siswa hanya bisa membuka rapornya, dan orang tua melihat anaknya di bagian "Sudah lulus atau keluar" di beranda. Halaman lain tetap tertutup.

**Dashboard siswa**
- Grafik rata-rata nilai kelas semester berjalan diganti rapor terakhir yang sudah terbit, supaya nilai tidak terlihat sebelum rapor dibagikan.

**Keamanan login**
- Percobaan login yang salah sekarang juga dibatasi per alamat IP, supaya password tidak bisa ditebak ke banyak akun dari satu komputer.

**Data pribadi**
- NIK siswa di backup harian per sekolah tetap terenkripsi. Ekspor data untuk sekolah dari halaman pengelola masih menampilkan NIK yang bisa dibaca.

## Versi 1.2.0

**Keuangan siswa (modul baru)**
- Nyalakan di Pengaturan → Modul. Menu Keuangan muncul di sidebar admin.
- Jenis tagihan sekolah: SPP bulanan, daftar ulang, seragam dan lainnya, dengan nominal bawaan.
- Terbitkan tagihan untuk semua siswa, beberapa kelas atau siswa tertentu. SPP bisa diterbitkan untuk beberapa bulan sekaligus. Siswa yang sudah punya tagihan yang sama dilewati.
- Catat pembayaran tunai atau transfer, beberapa tagihan sekaligus atau dicicil, lalu cetak kuitansi PDF dengan nomor urut.
- Potongan atau beasiswa per tagihan. Tagihan dan pembayaran yang salah dibatalkan dengan alasan, tidak dihapus.
- Tunggakan per kelas dan per siswa, termasuk siswa yang sudah lulus atau keluar, dan laporan penerimaan per tanggal.
- Admin bisa menunjuk guru sebagai bendahara di Keuangan → Jenis Tagihan. Bendahara membuka menu Keuangan tanpa akses admin lain.
- Orang tua melihat tagihan dan sisa pembayaran anaknya di halaman anak, dan siswa di menu Tagihan. Keduanya bisa membuka kuitansi pembayaran.

**Tabungan siswa (modul baru)**
- Nyalakan di Pengaturan → Modul. Admin atau guru bendahara mencatat setoran dan penarikan dengan bukti bernomor.
- Saldo per kelas dan per siswa. Penarikan tidak bisa melebihi saldo, dan transaksi yang salah dibatalkan dengan alasan.
- Siswa dan orang tua melihat saldo dan riwayat tabungan, dan bisa membuka buktinya.

## Versi 1.1.0

**Zona waktu sekolah**
- Sekolah memilih zona waktunya sendiri (WIB, WITA atau WIT) di Pengaturan → Identitas Sekolah. Sekolah yang sudah ada memakai WIB.
- Presensi pagi tersimpan di tanggal hari itu. Sebelumnya, presensi yang diisi sebelum jam 07.00 WIB ditolak untuk hari itu dan formnya terbuka di tanggal kemarin.
- Tanggal pengumuman, jadwal input nilai, masa langganan, waktu di Log Akses Data dan tanggal di bagian atas halaman mengikuti zona waktu sekolah.

**Foto siswa dan guru**
- Foto hanya bisa dibuka oleh akun sekolah yang boleh melihat orangnya: admin, wali kelas, siswa itu sendiri dan orang tuanya. Sebelumnya foto bisa dibuka siapa pun yang tahu alamat filenya.

## Versi 1.0.0

Rilis pertama siakad untuk banyak sekolah.

**Data sekolah**
- Identitas sekolah (nama, NPSN, jenjang, naungan, kop dan kepala sekolah) diatur sendiri di Pengaturan → Identitas Sekolah.
- Halaman Persiapan Sekolah memandu langkah awal: tingkat, mata pelajaran, guru, kelas dan siswa.
- Katalog mata pelajaran sekolah dan penugasan mengajar per kelas.
- Impor guru dan siswa dari Excel, dengan pratinjau sebelum disimpan.
- Data siswa dan guru lebih lengkap: NIS, NIK (disimpan terenkripsi), tanggal masuk, nomor HP orang tua, NUPTK.
- Guru, kelas dan mata pelajaran yang tidak dipakai lagi dinonaktifkan, bukan dihapus, supaya nilai lama tetap utuh.

**Login dan akun**
- Siswa login dengan NISN, guru dengan NIP atau email.
- Semua akun bisa mengganti password sendiri. Admin bisa membuat password baru untuk guru, siswa dan admin lain.

**Penilaian dan rapor**
- Kriteria ketercapaian per mata pelajaran dan batas predikat diatur per sekolah.
- Rincian penilaian per tujuan pembelajaran, nilai sumatif akhir semester, nilai akhir dan deskripsi capaian yang tersusun otomatis.
- Ekstrakurikuler dan kokurikuler di rapor.
- Pengaturan rapor: bagian yang tampil, kolom tambahan, ukuran kertas dan tempat tanda tangan.
- Penerbitan rapor per kelas, cetak rapor satu kelas dalam satu PDF, dan leger kelas dalam Excel.

**Modul tambahan** (dinyalakan di Pengaturan → Modul)
- Presensi harian: hadir, sakit, izin dan alpa per hari, langsung terhitung di rapor.
- Pengumuman dan agenda untuk guru, siswa dan orang tua.
- Akun orang tua: login dengan nomor HP untuk melihat rapor yang sudah terbit, presensi dan pengumuman anaknya.

**Data pribadi**
- Log akses data: siapa melihat, mengubah, mencetak atau mengunduh data siswa, di Pengaturan → Log Akses Data.
- Backup otomatis setiap malam, dengan salinan terenkripsi yang disimpan di luar server.

**Langganan**
- Halaman Pengaturan → Langganan: masa langganan sekolah, tagihan dan cara membayar.
