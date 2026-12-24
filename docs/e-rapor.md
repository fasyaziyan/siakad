# Mengisi format nilai e-Rapor

Guru yang sekolahnya memakai e-Rapor (Kemendikdasmen) tidak perlu mengetik nilai dua kali. Guru mengunduh format nilai dari e-Rapor, mengunggahnya ke siakad, memeriksa pratinjaunya, lalu mengunduh file yang sudah terisi untuk diimpor ke e-Rapor.

> **Belum diuji dengan e-Rapor asli.** Susunan file diambil dari gambar di Panduan e-Rapor SLB 2025.1 halaman 148. Isi kolom tersembunyinya tidak terlihat di sana. Uji dulu dengan satu kelas di e-Rapor SMP dan SMA sebelum fitur ini ditawarkan ke sekolah atau ditulis di halaman produk.

## Cara membuka

- Guru: **Daftar Pelajaran**, tombol **e-Rapor**. Hanya mapel yang dia ajar, dan tetap bisa dibuka di luar jadwal input nilai.
- Admin: **Nilai per Mapel**, pilih mapel, tombol **Isi format e-Rapor**. Semua mapel.
- Madrasah (naungan Kemenag) memakai RDM, jadi tombolnya tidak tampil dan halamannya 404.

## Yang diisi

- **Nilai rapor** dari nilai akhir mapel di semester yang dipilih. Nilai kosong dan 0 tidak ditulis, karena e-Rapor menerima 1 sampai 100.
- **T atau R** per tujuan pembelajaran (TP). T kalau nilai TP mencapai kriteria mapel, R kalau di bawahnya. e-Rapor meminta paling sedikit satu R kalau nilai rapor di bawah 100, jadi kalau semua TP mencapai kriteria, TP dengan nilai terendah menjadi R. Kalau nilai semua TP sama, siakad tidak memilih dan guru mengisinya di file.
- Sel lain, termasuk kolom tersembunyi, rumus validasi dan kode TP, tidak diubah.

Siswa dicocokkan dengan NISN. Baris yang NISN-nya tidak ditemukan atau dobel tidak diisi dan diberi catatan. TP dicocokkan dengan teksnya; yang berbeda bisa dipasangkan sendiri di pratinjau.

Format lama dengan kolom teks capaian tertinggi dan terendah belum didukung dan ditolak dengan penjelasan.

## Data

- File yang diunggah disimpan terenkripsi di cache selama 30 menit, hanya untuk akun yang mengunggah. Data nilai di siakad tidak berubah.
- Tiap unduhan masuk riwayat akses data (`unduh_erapor`).

## Deploy

Tidak ada migration. Ada pustaka baru, `phpoffice/phpspreadsheet`, jadi jalankan `composer install`. Pustaka ini dipakai karena OpenSpout tidak bisa mengubah file yang sudah ada.
