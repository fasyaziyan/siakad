# Data sekolah: mata pelajaran dan penugasan mengajar

Bagian dari tahap 2 (onboarding dan data). Lihat juga [multi-sekolah.md](multi-sekolah.md).

## Mata pelajaran (katalog) dan penugasan mengajar

- **Data master → Mata Pelajaran** (`/mata-pelajaran`): katalog mata pelajaran sekolah. Tiap baris punya kode singkat (misalnya `MTK`), nama, kelompok (Umum, Agama, Muatan lokal, Pilihan) dan urutan di rapor. Kode dan nama unik per sekolah; kode boleh dikosongkan dan dibuat otomatis dari nama. Mata pelajaran yang tidak diajarkan lagi dinonaktifkan; yang masih dipakai kelas tidak bisa dihapus.
- **Data master → Penugasan Mengajar** (`/mapel`): mata pelajaran di tiap kelas dengan gurunya. Satu mata pelajaran hanya sekali di satu kelas. Tombol kelas di bagian **Atur per kelas** (atau ikon buku di daftar Kelas) membuka satu halaman untuk satu kelas: centang mapel yang diajarkan dan pilih gurunya, lalu Simpan. Mapel yang tidak dicentang lagi dinonaktifkan kalau sudah punya nilai, dan dihapus kalau belum. **Salin dari kelas** mengisi centang dan guru dari kelas lain (belum tersimpan sampai Simpan ditekan).
- Nama mapel di kelas selalu sama dengan nama di katalog. Mengganti nama di katalog mengganti nama di semua kelas; rapor yang sudah dikunci tetap memakai nama yang disalin saat dikunci.
- Rapor menampilkan kode mata pelajaran (dulu ID mapel) dan mengurutkan mapel menurut urutan katalog.
- Mapel baru mendapat ID ULID. Mapel lama tetap memakai ID `MPL-…`.
- Guru yang mengajar mapel di semester lalu tetap tercatat di rapor yang sudah dikunci (`detnilai.snapshot_nip_guru`), jadi mengganti guru untuk semester baru tidak mengubah riwayat.

## Deploy

Migration: `2026_12_28_000000_create_mata_pelajaran`. Ia membuat tabel `mata_pelajaran` dan kolom `mapel.id_mata_pelajaran`, lalu memindahkan mapel yang sudah ada ke katalog: mapel dengan nama yang sama di satu sekolah (huruf besar/kecil, spasi dan tanda baca diabaikan, jadi `Al-Qur'an Hadis` dan `Al Quran Hadis` jadi satu) menjadi satu mata pelajaran, dengan ejaan yang paling sering dipakai. Kode, kelompok dan urutan ditebak dari nama. Tidak ada mapel, nilai atau rapor yang dihapus.

1. Backup database (`mysqldump`, seperti di multi-sekolah.md).
2. `php artisan down`, `git pull`, `composer install --no-dev --optimize-autoloader`.
3. `php artisan migrate --force`, lalu `php artisan optimize:clear`.
4. `php artisan up`. Login sebagai admin, buka **Mata Pelajaran**, dan rapikan kode, kelompok dan urutannya. Cek juga apakah ada dua mata pelajaran yang sebenarnya sama tapi ditulis berbeda (misalnya `IPA` dan `Ilmu Pengetahuan Alam`); kalau ada, pindahkan mapel di kelasnya ke salah satu lewat Penugasan Mengajar (ubah mapel), lalu nonaktifkan atau hapus yang lain.

Rollback: `php artisan migrate:rollback --step=1` menghapus katalog dan kolomnya. Nama mapel yang sudah disamakan ejaannya tidak dikembalikan.
