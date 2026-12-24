# Langganan dan tagihan

Langganan dibayar manual (transfer atau QRIS) dan dikonfirmasi pengelola di halaman `/pengelola`. Belum ada payment gateway.

## Masa langganan

Setiap sekolah punya **Berlaku sampai** (`sekolah.langganan_sampai`) dan **Paket** (`sekolah.paket`). Keduanya diatur di kartu **Langganan** halaman sekolah di `/pengelola`.

| Status | Kapan | Yang terjadi |
| --- | --- | --- |
| Tanpa batas | Berlaku sampai kosong | Tidak ada batas. Sekolah yang sudah ada (MTs Al Fajar) mulai di sini. |
| Aktif | Sampai hari terakhir langganan | Normal. |
| Segera habis | 30 hari terakhir (`SIAKAD_LANGGANAN_PERINGATAN`) | Admin sekolah melihat pengingat di atas halaman. |
| Masa tenggang | 14 hari setelah habis (`SIAKAD_LANGGANAN_TENGGANG`) | Semua tetap bisa dipakai. Admin melihat peringatan kapan sekolah jadi baca saja. |
| Baca saja | Setelah masa tenggang | Semua orang masih bisa login, membuka halaman, melihat dan mencetak rapor. Menyimpan, mengubah dan menghapus data ditolak. Login, logout, ganti password dan bantuan pengelola tetap jalan. Spanduk merah tampil untuk semua peran. Tidak ada data yang dihapus. |

Begitu **Berlaku sampai** diperpanjang (langsung, atau dengan menandai tagihan lunas), sekolah kembali normal saat itu juga.

Menghentikan sekolah sepenuhnya (alamatnya menolak semua akses) tetap lewat tombol **Hentikan sekolah**, terpisah dari langganan.

## Paket

| Paket | Modul yang bisa dinyalakan |
| --- | --- |
| Rapor (`rapor`) | Pengumuman dan agenda |
| Lengkap (`lengkap`) | Semua modul |
| Belum dipilih, atau teks bebas lama | Semua modul |

Fitur inti (data siswa, guru dan kelas, nilai, rapor, Akhir Semester, impor Excel, logo dan warna) ada di semua paket. Daftar modul tiap paket ada di `App\Support\Paket`.

Admin sekolah tetap menyalakan modulnya sendiri di **Pengaturan → Modul**; modul di luar paket tampil tapi tidak bisa dinyalakan. Begitu paket diturunkan ke Rapor, modul di luar paket langsung mati (menunya hilang, halamannya 404, orang tua tidak bisa login). Datanya dan pilihan modulnya tetap tersimpan, dan aktif lagi begitu paket dinaikkan.

Batas jumlah siswa per harga tidak dijaga aplikasi: cocokkan dengan jumlah siswa di halaman sekolah saat membuat tagihan.

## Tagihan

Di halaman sekolah, **Buat tagihan**: keterangan, jumlah (rupiah), jatuh tempo, dan periode yang dibayar. Nomornya otomatis, urut per tahun: `INV-2027-0001`.

- **Cetak**: halaman tagihan untuk dicetak atau disimpan sebagai PDF dari browser, lalu dikirim ke sekolah.
- **Lunas**: isi tanggal bayar dan cara bayar. Kalau tagihan punya periode, langganan diperpanjang sampai akhir periode itu (tidak pernah dipendekkan). Centang bisa dimatikan.
- **Batal**: untuk tagihan yang belum dibayar.

Menu **Tagihan** di halaman pengelola menampilkan semua tagihan, jumlah yang belum dibayar dan yang lunas tahun ini. Semua tindakan tercatat di log pengelola. Tagihan tetap tersimpan walaupun data sekolahnya dihapus (nama sekolah disalin di tagihan).

Admin sekolah melihat status langganan, tagihan sekolahnya dan cara membayar di **Pengaturan → Langganan**, dan bisa mencetak tagihannya.

## Penerima pembayaran

Isi di `.env`, lalu `php artisan config:cache`:

```
SIAKAD_PENAGIH_NAMA="Nama usahamu"
SIAKAD_PENAGIH_ALAMAT="Alamat usahamu"
SIAKAD_PENAGIH_KONTAK="WhatsApp atau email untuk konfirmasi"
SIAKAD_PENAGIH_REKENING="Nama bank nomor rekening\na.n. nama pemilik"
```

`\n` di `SIAKAD_PENAGIH_REKENING` jadi baris baru. Kalau kosong, halaman Langganan sekolah meminta mereka menghubungi pengelola.

Harga tidak ditulis di kode: jumlahnya diketik per tagihan.

## Deploy

Migration `2027_01_09_000000_langganan_dan_tagihan` menambah kolom `langganan_sampai` dan `paket` (kosong) di `sekolah` dan tabel `tagihan`. Sekolah yang sudah ada jadi **Tanpa batas**, jadi tidak ada yang berubah sampai kamu mengisi Berlaku sampai.

1. Backup database.
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`.
3. Isi data penerima pembayaran di `.env` (lihat atas), lalu `php artisan optimize:clear` atau `php artisan config:cache`.
4. `php artisan up`. Di `/pengelola`, kolom Langganan di daftar sekolah harus menunjukkan Tanpa batas.

Rollback: `php artisan migrate:rollback --step=1` menghapus tabel `tagihan` dan dua kolom baru di `sekolah`.
