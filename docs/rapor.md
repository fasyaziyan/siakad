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
