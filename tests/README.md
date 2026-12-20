# Tes otomatis siakad

Jalankan semua tes:

```
php artisan test
```

atau `composer test` (membersihkan cache config dulu). Satu file saja: `php artisan test tests/Feature/CetakPdfTest.php`.

Tes memakai SQLite in-memory (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL kamu dan tidak butuh `.env`. Yang dibutuhkan hanya PHP 8.3+ dengan ekstensi `pdo_sqlite`, lalu `composer install`.

## Data tes

Setiap tes mulai dari database kosong yang dibuat di `tests/Concerns/BuildsSiakadSchema.php`, lalu diisi data contoh dari `tests/Concerns/SeedsSiakadData.php`:

- admin `admin@siakad.test`
- wali kelas `wali@siakad.test` (wali kelas VII-A, mengajar Matematika)
- guru `guru@siakad.test` (mengajar Bahasa Indonesia)
- siswa `budi@siakad.test` dan `siti@siakad.test` di kelas VII-A, kurikulum 2026/2027 Ganjil

Semua password-nya `password`.

Skema tidak dibuat dari migration karena `php artisan migrate` di database kosong masih gagal (lihat bagian bawah). Kalau migration sudah diperbaiki, `BuildsSiakadSchema` bisa diganti trait `RefreshDatabase` bawaan Laravel.

## Yang dites

| File | Isi |
|---|---|
| `AuthTest` | Login admin, guru, wali kelas dan siswa, password salah, tamu diarahkan ke login, logout |
| `HalamanTest` | Halaman utama tiap role terbuka (200), plus isi rapot siswa dan peringkat kelas |
| `DataTablesTest` | Semua endpoint ajax DataTables membalas JSON dengan jumlah baris yang benar |
| `CetakPdfTest` | 4 PDF: rapot oleh siswa, rapot oleh wali kelas, rapot dari menu admin, absensi kelas |
| `GantiPasswordGuruTest` | Komponen Livewire ganti password guru, termasuk validasinya |
| `NilaiRapotTest` | Guru simpan nilai, wali simpan catatan rapot, admin ubah KKM, total dan rata-rata rapot |
| `UpdateStatusJadwalTest` | Perintah `update:status` dan jadwalnya tiap menit |
| `HakAksesTest` | Tiap role hanya bisa membuka menunya sendiri (role lain 403): siswa dan guru tidak bisa membuka menu admin, guru hanya mengisi nilai mapelnya sendiri, wali kelas hanya membuka siswa kelasnya, input nilai dan catatan rapot ditolak saat jadwal tidak aktif |
| `FotoDanPasswordTest` | Input `oldfoto` tidak bisa menghapus file lain, `default.png` tidak ikut terhapus, password awal akun baru acak, perintah `siakad:password-default` |

## Belum dites (sudah rusak sejak sebelum upgrade)

Halaman ini error dengan data yang sekarang, jadi tidak dimasukkan ke tes:

- `/rapot`, `/rapot/edit/{id}` dan `/rapot/index2`: view-nya memakai kolom lama `id_rapot`, sehingga `route('raport.edit' / 'raport.update' / 'raport.cetakpdf')` dapat id kosong. `RaportController@store`, `@update` dan `@nilai_kurang` juga memakai kolom nilai lama (`n_hadits`, dst.) yang tidak ada lagi di tabel `rapot`.
- `/mapel/json`: method `MapelController::json` tidak ada.
- `/coba`: variabel `$siswa_kelas` tidak didefinisikan.
- Form tambah/edit/hapus (guru, siswa, kelas, mapel, dst.) belum dites.
- `php artisan migrate` di database kosong gagal: migration `2021_12_08_010046_edii_table_siswa` menambah `email`/`password` ke `siswa` untuk kedua kalinya, dan dua migration `rapot` dari Des 2021 jalan sebelum `create_rapot` (2022).

Catatan: SQLite tidak membedakan huruf besar/kecil nama tabel, jadi tes tidak menangkap `DB::table('Kelas')` di sidebar yang gagal di MySQL Linux.
