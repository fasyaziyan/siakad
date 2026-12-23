# Rapor: penilaian dan rapor yang bisa diatur per sekolah

Bagian dari tahap 3 (rapor baru yang bisa diatur). Lihat juga [multi-sekolah.md](multi-sekolah.md) dan [data-sekolah.md](data-sekolah.md).

## Kriteria ketercapaian dan predikat

Satu KKM untuk semua mapel diganti **kriteria ketercapaian per mata pelajaran**.

- **Pengaturan → Penilaian** (`/pengaturan-penilaian`): kriteria bawaan sekolah (0 sampai 100), kriteria tiap mata pelajaran aktif (kosongkan untuk memakai kriteria bawaan), dan batas bawah predikat A, B dan C. Nilai di bawah batas C mendapat predikat D. Batasnya harus urut (A > B > C).
- Kriteria satu mata pelajaran juga bisa diubah di form **Mata Pelajaran**; daftar mata pelajaran menampilkan kriteria yang berlaku (dengan tanda *bawaan* kalau memakai kriteria sekolah).
- Sekolah yang belum mengatur memakai kriteria 75 dan predikat A ≥ 90, B ≥ 75, C ≥ 70 (sama dengan batas yang dulu ditulis langsung di cetak rapor).
- Pengaturan disimpan di `sekolah.pengaturan['penilaian']`; kriteria per mata pelajaran di `mata_pelajaran.kriteria`.
- Kriteria dipakai di input nilai guru (tanda dan ringkasan "di bawah kriteria"), tabel rapor (kolom Kriteria dan Predikat), cetak rapor (kolom KRITERIA, TUNTAS/TIDAK TUNTAS dan predikat) dan dashboard.
- **Rapor yang dikunci** (tutup semester atau `siakad:kunci-rapot`) menyimpan kriteria tiap mapel di `detnilai.snapshot_kriteria`, jadi mengubah kriteria tidak mengubah rapor lama. Rapor yang dikunci sebelum perubahan ini memakai KKM yang dulu disalin ke `rapot.kkm`. Predikat selalu dihitung dari batas predikat sekolah sekarang.
- Menu dan tombol **Nilai KKM** di halaman Rapot Siswa dihapus, begitu juga route `POST /nilai/setkkm`.

## Siswa perlu perhatian (pengganti peringkat kelas)

Kartu **Peringkat Kelas** di dashboard admin dan guru (urut total nilai) diganti **Siswa Perlu Perhatian**: pilih kelas, lalu tampil siswa aktif yang punya nilai di bawah kriteria mata pelajarannya di semester berjalan, atau alpa 3 hari lebih di rapor semester berjalan. Urutannya: paling banyak mapel di bawah kriteria, lalu alpa terbanyak, lalu nama. Arahkan kursor ke jumlah mapel untuk melihat nama mapelnya.

Route `GET /dashboard/peringkat` diganti `GET /dashboard/perhatian?id_kelas=…`.

## Deploy

Migration: `2026_12_30_000000_kriteria_penilaian`.

- Menambah kolom kosong `mata_pelajaran.kriteria` dan `detnilai.snapshot_kriteria`.
- Memindahkan KKM tiap sekolah (tabel `kkm`) ke pengaturan sekolah sebagai kriteria bawaan, lalu **menghapus tabel `kkm`**. Sekolah tanpa baris KKM memakai kriteria 75.
- Tidak ada nilai, rapor atau mata pelajaran yang diubah.

1. Backup database (`mysqldump`, seperti di multi-sekolah.md).
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`.
3. `php artisan migrate --force`, lalu `php artisan optimize:clear`.
4. `php artisan up`. Login sebagai admin, buka **Pengaturan → Penilaian**, cek kriteria bawaan (harus sama dengan KKM lama), lalu isi kriteria mata pelajaran yang berbeda dan batas predikat kalau sekolah memakai batas lain.

Rollback: `php artisan migrate:rollback --step=1` membuat tabel `kkm` lagi dari kriteria bawaan tiap sekolah dan menghapus kedua kolom baru. Kriteria per mata pelajaran dan batas predikat yang sudah diatur hilang.

## Rincian penilaian, nilai akhir dan deskripsi capaian

Bagian 2 tahap 3. Guru mapel mengisi nilai lebih rinci di halaman input nilai (`/rapot/mapel/{mapel}`), selama jadwal input nilai aktif. Jadwal terbuka sendiri saat tanggal mulainya tiba dan tertutup setelah tanggal selesai; admin bisa membukanya lebih awal atau menutupnya di halaman Jadwal Input Nilai.

- **Tujuan pembelajaran (TP)**: kartu di atas tabel nilai. Guru menambah TP satu per satu (paling banyak 12 per mapel per semester, 500 huruf), mengubah teksnya, atau menghapusnya. TP milik satu mapel kelas di semester berjalan; semester baru mulai tanpa TP.
- **Tanpa TP**, cara lama tetap: guru mengisi nilai akhir langsung, ditambah kolom deskripsi capaian.
- **Dengan TP**, tabel berisi kolom TP1, TP2, dst., SAS (sumatif akhir semester), nilai akhir (dihitung langsung selagi mengetik) dan deskripsi. Nilai akhir = rata-rata nilai TP yang terisi × bobot TP + SAS × sisa bobot, dibulatkan. Kalau salah satunya kosong, yang ada dipakai penuh. Bobot diatur admin di **Pengaturan → Penilaian** (bawaan 50%).
- Menambah atau menghapus TP menghitung ulang nilai akhir siswa yang sudah punya nilai TP atau SAS. Nilai akhir yang diisi langsung sebelum ada TP tidak berubah sampai guru mengisi nilai TP atau SAS siswa itu. Rapor yang sudah dikunci tidak ikut berubah.
- **Deskripsi capaian otomatis** dari nilai TP: TP tertinggi menjadi "Menunjukkan penguasaan yang sangat baik dalam …" (di atas batas predikat A) atau "yang baik dalam …" (mencapai kriteria); TP terendah menjadi "Perlu bantuan dalam …" (di bawah kriteria) atau "Perlu peningkatan dalam …". Teks otomatis tampil sebagai petunjuk di kotak deskripsi. Guru boleh menulis deskripsi sendiri; kotak yang dikosongkan atau berisi teks yang sama dengan yang otomatis tetap otomatis (ikut berubah kalau nilai berubah).
- Tutup semester menyalin deskripsi otomatis ke rapor yang dikunci, jadi TP yang diubah kemudian tidak mengubah rapor lama.
- **Rapor**: tabel rapor admin, wali kelas dan siswa punya kolom Nilai Akhir dan Capaian Kompetensi. **Cetak rapor** sekarang memakai format Kurikulum Merdeka: bagian A. Intrakurikuler dengan kolom No, Mata Pelajaran, Nilai Akhir dan Capaian Kompetensi, dikelompokkan menurut kelompok mata pelajaran (Agama, Umum, Muatan lokal, Pilihan) sesuai katalog. Kolom kriteria, predikat, jumlah dan rata-rata tidak dicetak lagi (masih tampil di halaman rapor). Baris "Pendidikan Agama" yang dulu selalu mengelompokkan empat mapel pertama dihapus.

Tabel baru: `tujuan_pembelajaran` (id_mapel, id_kuri, urutan, deskripsi) dan `nilai_tp` (id_tp, id_siswa, nilai). Kolom baru `detnilai.nilai_sas` dan `detnilai.deskripsi`. `detnilai.nilai` tetap nilai akhir, jadi semua halaman lain (dashboard, nilai per mapel, kunci rapor) tidak berubah.

### Deploy

Migration: `2026_12_31_000000_rincian_penilaian` (hanya tabel dan kolom baru yang kosong; nilai lama tetap jadi nilai akhir).

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Cek satu rapor di **Rapot Siswa** dan cetak PDF-nya untuk melihat format baru. Beri tahu guru bahwa deskripsi capaian sekarang bisa diisi, dan TP bisa ditambahkan di halaman input nilai.

Rollback: `php artisan migrate:rollback --step=1` menghapus kedua tabel dan kolom baru (nilai TP, SAS dan deskripsi hilang; nilai akhir tetap).

## Ekstrakurikuler

Bagian 3 tahap 3.

- **Nilai & rapor → Ekstrakurikuler** (`/ekstrakurikuler`, admin): daftar kegiatan dengan pembina (guru) dan tanda **Wajib** (Permendikdasmen 13/2025 mewajibkan sekolah menyediakan minimal Pramuka). Nama unik per sekolah (huruf besar/kecil diabaikan). Kegiatan yang sudah punya anggota tidak bisa dihapus; nonaktifkan saja.
- **Anggota** (`/ekstrakurikuler/anggota/{id}`): siswa aktif yang ikut di semester berjalan, ditambah per kelas sekaligus atau dipilih satu per satu. Tiap anggota diberi predikat (Sangat Baik, Baik, Cukup, Kurang) dan keterangan, atau dikeluarkan. Semester anggota adalah semester kelas siswa saat ditambahkan, jadi setelah tutup semester daftar anggota mulai kosong lagi.
- **Guru pembina** mendapat menu **Ekstrakurikuler** (`/ekskul-saya`) dan bisa mengisi anggota, predikat dan keterangan kegiatan yang dia bina, selama jadwal input nilai aktif (di luar jadwal hanya bisa melihat). Admin bisa kapan saja. Guru lain tidak bisa membuka kegiatan yang bukan binaannya.
- **Rapor**: halaman rapor admin, wali kelas dan siswa punya tabel Ekstrakurikuler, dan cetak rapor punya bagian **C. Ekstrakurikuler** (kegiatan, predikat, keterangan; kegiatan wajib di atas).
- Tutup semester menyalin nama kegiatan ke rapor yang dikunci, dan anggota yang rapornya dikunci tidak bisa diubah atau dikeluarkan.

Tabel baru: `ekstrakurikuler` (nama, id_pembina, wajib, aktif) dan `anggota_ekskul` (id_ekskul, id_siswa, id_kuri, predikat, keterangan, snapshot_nama).

### Deploy

Migration: `2027_01_01_000000_create_ekstrakurikuler` (tabel baru saja).

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Tambahkan kegiatan ekstrakurikuler sekolah dan pembinanya, lalu anggota semester ini.

Rollback: `php artisan migrate:rollback --step=1` menghapus kedua tabel.

## Kokurikuler

Bagian 4 tahap 3. Kokurikuler menggantikan P5 sejak tahun ajaran 2025/2026 dan dinilai dengan deskripsi per siswa.

- **Nilai & rapor → Kokurikuler** (`/kokurikuler`, admin): kegiatan per semester dengan nama, tema, koordinator (guru), kelas peserta, dan dimensi yang dinilai. Pilihannya delapan dimensi profil lulusan (Keimanan dan Ketakwaan terhadap Tuhan YME, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi); madrasah juga mendapat Panca Cinta (Cinta Allah dan Rasul-Nya, Cinta Ilmu, Cinta Lingkungan, Cinta Diri dan Sesama, Cinta Tanah Air). Kegiatan yang sudah punya nilai tidak bisa dihapus atau dipindah semester.
- **Nilai** (`/kokurikuler/nilai/{id}`): peserta adalah siswa aktif di kelas peserta yang semesternya sama dengan kegiatan. Tiap siswa diberi capaian per dimensi: MB (Mulai Berkembang), SB (Sedang Berkembang), BSH (Berkembang Sesuai Harapan), SAB (Sangat Berkembang), dan deskripsi. Deskripsi yang dikosongkan dibuat otomatis dari dimensi dengan capaian tertinggi dan terendah ("Ananda sangat berkembang dalam dimensi … Masih mulai berkembang dalam dimensi …"). Siswa yang semua capaian dan deskripsinya dikosongkan dihapus nilainya.
- **Guru koordinator** mendapat menu **Kokurikuler** (`/kokurikuler-saya`) dan mengisi capaian selama jadwal input nilai aktif (di luar jadwal hanya melihat). Admin bisa kapan saja.
- **Rapor**: halaman rapor menampilkan kegiatan dan deskripsinya; cetak rapor punya bagian **B. Kokurikuler** di antara A. Intrakurikuler dan C. Ekstrakurikuler (urutan rapor Kurikulum Merdeka).
- Tutup semester menyalin nama kegiatan dan deskripsi otomatis ke rapor yang dikunci.

Tabel baru: `kokurikuler` (id_kuri, nama, tema, id_koordinator, dimensi), `kokurikuler_kelas`, dan `nilai_kokurikuler` (capaian per dimensi, deskripsi, snapshot_nama).

### Deploy

Migration: `2027_01_02_000000_create_kokurikuler` (tabel baru saja).

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Tambahkan kegiatan kokurikuler semester ini, kelas dan dimensinya, lalu koordinator mengisi capaian.

Rollback: `php artisan migrate:rollback --step=1` menghapus ketiga tabel.

## Pengaturan rapor

Bagian 5a tahap 3. Tiap sekolah mengatur bentuk rapornya sendiri di **Pengaturan → Rapor** (`/pengaturan-rapor`, admin). Disimpan di `sekolah.pengaturan['rapor']`, tanpa migrasi.

- **Komponen rapor**: kokurikuler, ekstrakurikuler, ketidakhadiran, catatan wali kelas, dan tanda tangan orang tua/wali bisa dimatikan. Intrakurikuler selalu ada. Komponen yang dimatikan tidak tampil di halaman rapor (admin, wali, siswa) maupun cetakannya, dan datanya tetap tersimpan. Huruf bagian di cetak rapor mengikuti komponen yang dipakai (misalnya tanpa kokurikuler: B. Ekstrakurikuler, C. Ketidakhadiran, D. Catatan Wali Kelas).
- Menyimpan catatan wali atau koreksi admin tidak mengubah isian komponen yang dimatikan, jadi isian lama tidak terhapus.
- **Kolom tambahan**: kriteria dan predikat di tabel intrakurikuler cetak rapor. Bawaannya mati, sesuai format Kurikulum Merdeka.
- **Ukuran kertas**: A4 (bawaan) atau F4/Folio (215 x 330 mm).
- **Tempat tanda tangan**: misalnya "Kediri", ditulis di atas tanda tangan kepala sekolah diikuti tanggal rapor.
- **Rapor setelah lulus**: berapa lama siswa yang lulus atau keluar, dan orang tuanya, masih bisa membuka dan mencetak rapor yang sudah terbit. Pilihannya tidak bisa, 6 bulan, 1 tahun (bawaan), 2 tahun atau 3 tahun, dihitung dari tanggal lulus atau keluar. Lihat **Rapor setelah lulus atau keluar** di bawah.
- Kop, kepala sekolah dan NIP-nya tetap dari **Identitas Sekolah**.

Sekolah yang belum mengatur apa pun mendapat rapor seperti sebelumnya: semua komponen nyala, A4, tanpa kolom kriteria dan predikat. Bedanya hanya ketidakhadiran dan catatan wali kelas sekarang bagian berhuruf (D dan E) di bawah ekstrakurikuler.

### Deploy

Tanpa migrasi.

## Rapor setelah lulus atau keluar

Rapor akhir justru paling dibutuhkan setelah siswa lulus atau pindah, misalnya untuk mendaftar ke sekolah berikutnya. Selama masa akses di Pengaturan Rapor (`App\Support\AksesLulus`):

- **Siswa** lulus atau keluar masih bisa login. Setelah login dia langsung masuk ke daftar rapor, dan hanya bisa membuka dan mencetak rapor yang sudah terbit. Halaman lain (dashboard, profil, presensi, tagihan, tabungan, pengumuman) diarahkan ke daftar rapor, dan menunya hanya Rapot.
- **Orang tua** melihat anak itu di bagian "Sudah lulus atau keluar" di berandanya, dengan tanggal akhir akses. Halaman anaknya hanya berisi rapor; presensi, tagihan, kuitansi dan tabungan tertutup.
- Setelah masa akses habis, atau kalau sekolah memilih "Tidak bisa dibuka lagi", siswa tidak bisa login dan sesinya ditutup, dan anak itu hilang dari halaman orang tua. Admin dan wali kelas terakhirnya tetap bisa mencetak rapor kapan saja.
- Siswa lulus atau keluar tanpa tanggal (data sebelum status siswa dicatat) tidak mendapat akses ini.

Tanpa migrasi.

1. `git pull`, `php artisan optimize:clear`.
2. Buka Pengaturan → Rapor dan sesuaikan dengan rapor sekolah.

## Akhir Semester

**Nilai & rapor → Akhir Semester** (`/semester`, admin) mengurutkan pekerjaan di akhir semester. Status tiap langkah dihitung dari data (`App\Services\AkhirSemester`), dan langkah berikutnya terbuka setelah yang sebelumnya selesai:

1. **Input nilai ditutup.** Selesai kalau tidak ada jadwal input nilai yang terbuka. Tombol **Tutup input nilai** menutup semua jadwal yang sedang terbuka.
2. **Periksa dan terbitkan rapor.** Tiap kelas dengan jumlah rapor yang lengkap dan status terbitnya. Sekolah yang tidak membagikan rapor lewat siakad bisa melanjutkan tanpa menerbitkan (`?lewati=1`).
3. **Siapkan semester berikutnya.** Membuat Genap tahun ajaran yang sama, atau Ganjil tahun ajaran berikutnya.
4. **Tutup semester.** Mengunci semua rapor lalu memindahkan semua kelas ke semester berikutnya. Ditolak selama input nilai masih dibuka, karena guru akan mengisi nilai semester baru dan siswa yang sudah punya nilai tidak bisa dinaikkan.
5. **Kenaikan kelas dan kelulusan** (hanya setelah semester Genap). Halaman menampilkan jumlah siswa yang belum dipindahkan per kelas sampai semuanya pindah, admin menekan **Kenaikan kelas sudah selesai** (disimpan di `sekolah.pengaturan.kenaikan_selesai`), atau nilai semester baru mulai diisi.

**Rapor yang belum lengkap** tidak langsung terbit. Admin melihat daftar siswa, bagian yang kosong dan siapa yang mengisinya, lalu harus mencentang bahwa dia tetap ingin menerbitkan. Aturan ini diperiksa di server, jadi berlaku juga dari halaman Penerbitan Rapor.

## Penerbitan, kelengkapan, cetak satu kelas dan leger

Bagian 5b tahap 3.

- **Penerbitan Rapor** (`/penerbitan-rapor`, admin; dibuka dari Akhir Semester, tombol **Rapor semester lain**): daftar kelas di satu semester dengan wali kelas, jumlah siswa yang rapornya lengkap, dan status terbit. Admin menerbitkan rapor satu kelas dengan tanggal rapor, atau membatalkannya.
- **Siswa** hanya melihat rapor semester yang kelasnya sudah diterbitkan, di daftar rapor, halaman rapor maupun cetakannya (yang belum terbit membalas 403). Admin dan wali kelas tetap bisa membuka semua rapor.
- **Tanggal rapor** dari penerbitan ditulis di atas tanda tangan, setelah tempat dari Pengaturan Rapor ("Kediri, 20 Desember 2026"). Tanpa tempat, baris itu tidak dicetak.
- **Kelengkapan** (`/rapor-kelas/{kelas}?kuri=`, admin dan wali kelas itu): tiap siswa dengan jumlah nilai akhir yang terisi dari jumlah mapelnya, dan yang belum: nilai, ketidakhadiran, catatan wali, kokurikuler (setiap kegiatan kokurikuler kelas itu). Komponen yang dimatikan di Pengaturan Rapor tidak dihitung.
- **Cetak satu kelas** (`/rapor-kelas/{kelas}/cetak`): semua rapor kelas itu dalam satu PDF, tiap siswa mulai di halaman baru, dengan ukuran kertas dari Pengaturan Rapor.
- **Leger** (`/rapor-kelas/{kelas}/leger`): file Excel satu baris per siswa, satu kolom nilai akhir per mapel (urut seperti rapor), jumlah, rata-rata, lalu sakit, izin dan tanpa keterangan (kalau ketidakhadiran dipakai).
- Wali kelas membukanya dari menu **Rapot Siswa**, kartu **Rapor satu kelas**.
- Peringkat kelas tidak ada di rapor maupun leger.

Tabel baru: `penerbitan_rapor` (id_kelas, id_kuri, tanggal, oleh; unik per sekolah, kelas dan semester).

### Deploy

Migration: `2027_01_03_000000_create_penerbitan_rapor`. Migration ini mencatat semua kelas dan semester yang sudah punya riwayat kelas, nilai atau rapot sebagai **sudah terbit** (tanpa tanggal, oleh "Data lama"), jadi siswa tidak kehilangan rapor yang sekarang bisa dibukanya, termasuk semester berjalan. Kelas dan semester baru menunggu diterbitkan admin.

1. Backup database.
2. `php artisan down`, `git pull`, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up`.
3. Kalau rapor semester berjalan belum boleh dilihat siswa, batalkan penerbitannya di Penerbitan Rapor.

Rollback: `php artisan migrate:rollback --step=1` menghapus tabelnya; siswa kembali melihat semua rapor.
