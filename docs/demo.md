# Sekolah demo

Untuk presentasi ke calon sekolah: satu sekolah contoh, **SMP Contoh Siakad**, dengan data yang terlihat seperti sekolah sungguhan. Akun demo tidak ditampilkan di mana pun; kamu membagikannya sendiri ke calon sekolah.

## Isinya

- Identitas sekolah lengkap (SMP, Kemendikdasmen), tingkat VII sampai IX, katalog mata pelajaran bawaan, kriteria 75.
- 9 guru, 3 kelas (VII A, VIII A, IX A) dengan wali kelas dan 8 mapel per kelas.
- 30 siswa dengan nama acak (bukan data orang sungguhan), tiga tujuan pembelajaran per mapel dengan nilai per tujuan dan sumatif akhir semester, nilai akhir dan deskripsi yang terhitung otomatis, dan catatan wali.
- Presensi 10 hari sekolah terakhir, 2 pengumuman, dan akun orang tua untuk semua siswa.
- Tagihan SPP tiap bulan semester berjalan dan satu Uang Kegiatan. Sebagian besar siswa lunas; sisanya menjadi contoh tunggakan, cicilan, potongan beasiswa dan pembayaran yang dibatalkan. Siswa demo dan orang tuanya melihat SPP bulan ini belum dibayar.
- Semua modul menyala dan jadwal input nilai aktif, jadi guru bisa mencoba mengisi nilai. Rapor VII A sudah diterbitkan, jadi siswa dan orang tua kelas itu bisa membukanya; VIII A dan IX A belum, supaya kamu bisa menunjukkan langkah Terbitkan di Penerbitan Rapor.
- Langganan tanpa batas.

## Membuat

```bash
php artisan siakad:demo --password=PASSWORD_DEMO
```

Perintah itu menampilkan empat akun untuk dicoba (admin, guru wali kelas VII A, siswa dan orang tua), semuanya dengan password yang sama. Tanpa `--password` dan tanpa `SIAKAD_DEMO_PASSWORD`, passwordnya dibuat acak. Akun demo tidak dipaksa ganti password.

Sekolah demo dibuka di `demo.SIAKAD_DOMAIN` (misalnya `demo.siakad.id`), atau slug lain lewat `SIAKAD_DEMO_SLUG`.

## Reset tiap malam

Supaya perubahan dari pengunjung tidak menumpuk, isi di `.env`:

```
SIAKAD_DEMO=true
SIAKAD_DEMO_PASSWORD=password-demo-yang-kamu-bagikan
```

lalu `php artisan config:cache`. Scheduler menjalankan `siakad:demo` tiap pukul 03.00 WIB (`SIAKAD_ZONA_WAKTU`): semua data sekolah demo dihapus lalu diisi ulang dengan data contoh yang sama, dengan password tetap. Nama siswa dan guru sama setiap reset.

Perintah ini hanya mau menghapus sekolah yang ditandai sebagai sekolah demo (dibuat oleh perintah ini sendiri). Kalau slug `demo` sudah dipakai sekolah sungguhan, perintahnya berhenti tanpa menghapus apa pun; pakai `SIAKAD_DEMO_SLUG` lain.

## Catatan

- Notifikasi pengumuman dan rapor baru tampil 15 menit setelah dibuat. Tulis pengumumannya sekitar 20 menit sebelum presentasi kalau mau ditunjukkan di akun orang tua.
- Sekolah demo ikut terhitung di halaman pengelola dan ikut backup harian, seperti sekolah lain.
- Kalau pengunjung mengganti password akun demo, akun itu kembali ke `SIAKAD_DEMO_PASSWORD` setelah reset malam berikutnya. Jalankan `php artisan siakad:demo` dengan tangan untuk mereset saat itu juga, misalnya sebelum presentasi.
