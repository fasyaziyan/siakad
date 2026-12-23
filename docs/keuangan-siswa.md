# Keuangan siswa

Modul **Keuangan siswa** mencatat tagihan sekolah ke siswa (SPP, daftar ulang,
seragam, buku), pembayaran tunai atau transfer dengan kuitansi PDF, dan
tunggakan per kelas. Modul ini bawaannya mati. Admin menyalakannya di
**Pengaturan → Modul**, lalu menu **Keuangan** muncul di sidebar admin.

Pembayaran dicatat manual oleh admin atau guru bendahara. Siakad tidak menerima uang dan tidak
tersambung ke bank atau payment gateway.

Semua jumlah dalam rupiah bulat. Isian boleh `150000`, `150.000`, `Rp 150.000`
atau dengan sen nol `150.000,00`. Isian dengan sen selain nol (`150.000,50`)
atau titik ribuan yang salah tempat (`1.50.000`) ditolak dan diminta diisi
ulang, supaya tidak terbaca sebagai angka lain. Aturan yang sama dipakai di
tabungan siswa.

## Alur

1. **Jenis Tagihan** (admin: di halaman Pengaturan; bendahara: di menu Keuangan): buat jenis yang dipungut sekolah. Periode *bulanan*
   untuk SPP (diterbitkan per bulan), *sekali* untuk daftar ulang, seragam,
   buku. Nominal bawaan bisa diubah saat menerbitkan. Jenis yang tidak
   dipakai lagi dinonaktifkan, tidak dihapus.
2. **Terbitkan Tagihan**: pilih jenis, nominal, dan untuk siapa (semua siswa
   aktif, beberapa kelas, atau siswa tertentu).
   - Bulanan: pilih bulan mulai dan sampai (paling banyak 12 bulan) dan
     tanggal jatuh tempo tiap bulan. Nama tagihan dibuat otomatis, misalnya
     "SPP Januari 2027". Tanggal 31 di bulan pendek jadi hari terakhir bulan itu.
   - Sekali: nama tagihan (kosong berarti nama jenisnya) dan tanggal jatuh tempo.
   - Siswa yang sudah punya tagihan jenis itu untuk bulan yang sama (atau nama
     yang sama untuk jenis sekali) dilewati, jadi menerbitkan ulang aman.
   - Hanya siswa aktif. Siswa lulus atau keluar tidak mendapat tagihan baru.
3. **Tunggakan & Siswa**: ringkasan per kelas (ditagih, dibayar, sisa, sisa
   yang lewat jatuh tempo, jumlah siswa yang masih punya sisa). Buka kelas
   untuk melihat tiap siswa, atau cari siswa dengan nama, NISN atau NIS.
   Siswa lulus atau keluar yang masih punya sisa tagihan tampil di satu baris
   sendiri dan tetap bisa dicari dan dibayar.
4. **Kartu keuangan siswa**: semua tagihan siswa itu dan riwayat
   pembayarannya.
   - **Catat pembayaran**: isi jumlah per tagihan. Boleh beberapa tagihan
     sekaligus dan boleh sebagian (cicilan), tapi tidak lebih dari sisanya.
     Tanggal bayar tidak boleh setelah hari ini (zona waktu sekolah).
   - Setiap pembayaran mendapat nomor kuitansi urut per sekolah per tahun
     tanggal bayar: `KW-2027-00001`. Kuitansi PDF (A5) berisi rincian,
     total, terbilang, cara bayar dan nama admin yang mencatat.
   - **Potongan**: beasiswa atau keringanan per tagihan, dengan keterangan.
     Potongan tidak boleh membuat yang harus dibayar kurang dari yang sudah
     dibayar.
   - **Batalkan tagihan**: hanya tagihan yang belum ada pembayarannya, dengan
     alasan. Tagihan batal tidak dihitung dan boleh diterbitkan ulang.
   - **Batalkan pembayaran**: untuk pembayaran yang salah dicatat, dengan
     alasan. Pembayaran tidak pernah dihapus; nomor kuitansinya tidak dipakai
     lagi, kuitansinya bertanda DIBATALKAN, dan sisa tagihannya kembali.
5. **Penerimaan**: semua pembayaran di antara dua tanggal dengan jumlah per
   cara bayar, untuk laporan bendahara. Pembayaran yang dibatalkan tetap
   tampil tapi tidak dijumlah. **Unduh Excel** mengunduh laporan untuk tanggal
   yang sedang ditampilkan, dengan nama tagihan yang dibayar. Di file itu
   jumlah pembayaran yang dibatalkan dikosongkan dan alasannya ditulis di
   kolom Keterangan. Unduhan dicatat di log akses.

## Bendahara

Admin mencentang guru yang menjadi bendahara di **Pengaturan → Jenis Tagihan**
(bagian Bendahara, hanya tampil untuk admin). Guru bendahara mendapat menu
Keuangan yang sama dengan admin, tapi tidak menu admin lain, dan tidak bisa
memilih bendahara. Guru yang dinonaktifkan kehilangan aksesnya. Kuitansi
mencantumkan nama guru yang mencatat. Disimpan di
`sekolah.pengaturan['keuangan']['bendahara']`.

## Pengingat lewat WhatsApp

Di daftar siswa satu kelas dan di halaman keuangan siswa ada tombol **Ingatkan**
untuk siswa yang punya tagihan harus dibayar. Tombol itu membuka WhatsApp di
HP atau komputer petugas (`wa.me`), ke nomor orang tua, dengan pesan yang sudah
berisi rincian dan jumlah tagihan. Petugas bisa mengubah pesannya, dan pesan
baru terkirim setelah dia menekan kirim. Tidak ada biaya dan tidak ada
layanan yang perlu didaftarkan.

- Nomornya dari **HP orang tua** di data siswa, atau dari akun orang tuanya.
- SPP bulan yang belum tiba tidak ikut ditagih.
- **Diingatkan** menampilkan tanggal terakhir tombol itu ditekan. Siakad tidak
  bisa tahu apakah pesannya benar-benar dikirim.
- Di sekolah demo, WhatsApp dibuka tanpa nomor tujuan, karena nomor HP di
  data demo karangan dan bisa saja milik orang lain.
- Setiap kali ditekan, tercatat di Log Akses Data, karena nama siswa dan
  tagihannya dibawa ke WhatsApp.

## Orang tua dan siswa

- Orang tua (modul akun orang tua) melihat tagihan dan pembayaran anaknya di
  halaman anak, dengan sisa yang belum dibayar, dan bisa membuka kuitansinya.
- Kalau modul **Notifikasi orang tua** nyala, orang tua mendapat pengingat
  tagihan yang baru terbit, mendekati atau lewat jatuh tempo. Lihat
  [notifikasi-ortu.md](notifikasi-ortu.md).
- Siswa melihat hal yang sama di menu **Tagihan**.
- Tagihan dan pembayaran yang dibatalkan tidak ditampilkan ke mereka, dan
  kuitansinya tidak bisa dibuka. Kuitansi siswa lain membalas 404.

## Tabungan siswa

Modul **Tabungan siswa** dinyalakan terpisah di **Pengaturan → Modul**, dan
bisa dipakai tanpa modul keuangan. Menu **Tabungan** muncul di grup Keuangan
untuk admin dan guru bendahara. Kalau modul keuangan mati, admin memilih
bendahara di halaman Tabungan.

- Halaman Tabungan: saldo semua siswa, setoran dan penarikan bulan ini, dan
  saldo per kelas. Buka kelas untuk saldo tiap siswa.
- Halaman tabungan satu siswa: catat setoran atau penarikan (tanggal tidak
  boleh setelah hari ini), riwayat, dan bukti PDF bernomor
  `TB-2027-00001` (urut per sekolah per tahun) dengan saldo setelahnya.
- Penarikan tidak boleh lebih dari saldo. Siswa yang sudah lulus atau keluar
  hanya bisa menarik saldonya.
- Transaksi yang salah dibatalkan dengan alasan, tidak dihapus. Setoran yang
  sudah terpakai untuk penarikan baru bisa dibatalkan setelah penarikannya
  dibatalkan.
- Siswa melihat saldo dan riwayatnya di menu **Tabungan**, orang tua di
  halaman anak. Yang dibatalkan tidak ditampilkan ke mereka.
- Tabel `tabungan_siswa`, aturan di `App\Services\TabunganSiswa`.

## Data pribadi

Membuka kartu keuangan siswa dan mencetak kuitansi dicatat di **Log Akses
Data**. Tabel keuangan ikut ekspor dan hapus data sekolah
(`App\Support\TabelSekolah`).

## Tabel

| Tabel | Isi |
| --- | --- |
| `jenis_tagihan` | Jenis tagihan sekolah, periode dan nominal bawaan |
| `tagihan_siswa` | Satu tagihan untuk satu siswa: nominal, potongan, `dibayar` (jumlah pembayaran yang tidak dibatalkan), jatuh tempo, kelas saat terbit |
| `pembayaran_siswa` | Satu pembayaran dengan nomor kuitansi; dibatalkan, tidak dihapus |
| `pembayaran_rincian` | Bagian satu pembayaran untuk satu tagihan |

Aturannya ada di `App\Services\KeuanganSiswa`.

## Belum ada

- Membayar tagihan langsung dari saldo tabungan.
- Pembayaran online lewat payment gateway (QRIS atau virtual account), dengan
  uang masuk ke rekening sekolah sendiri.
