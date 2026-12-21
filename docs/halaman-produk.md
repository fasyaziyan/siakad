# Halaman produk

Satu halaman penjelasan siakad untuk calon sekolah, tanpa harga: fitur, tangkapan layar dari sekolah demo, cara menjaga data siswa, cara mulai, dan tombol untuk menghubungi kamu lewat WhatsApp atau email.

## Mengaktifkan

Di `.env`:

```
SIAKAD_HOST_PRODUK=siakad.id,www.siakad.id
SIAKAD_PRODUK_NAMA=Siakad
SIAKAD_PRODUK_WHATSAPP=6281234567890
SIAKAD_PRODUK_EMAIL=halo@siakad.id
```

lalu `php artisan config:cache`. Arahkan DNS alamat itu ke server dan pasang virtual host serta HTTPS-nya.

- Di alamat produk hanya `/` yang terbuka; halaman lain (login, dashboard) membalas 404, dan alamat itu tidak membuka sekolah mana pun.
- Nomor WhatsApp ditulis dengan kode negara tanpa tanda plus. Tombol membuka WhatsApp dengan pesan awal "Halo, saya ingin tahu lebih lanjut tentang Siakad untuk sekolah kami." Kalau WhatsApp dan email kosong, tombol Hubungi tidak tampil.
- Nama di footer diambil dari `SIAKAD_PENAGIH_NAMA` kalau diisi.

**Perhatian:** kalau sekarang alamat utama itu membuka sekolah bawaan (`SIAKAD_SEKOLAH_BAWAAN`), setelah `SIAKAD_HOST_PRODUK` diisi alamat itu menampilkan halaman produk. Pastikan sekolah bawaan sudah dibuka di subdomainnya sendiri atau domain sekolah.

## Isi dan gambar

Teks ada di `resources/views/produk.blade.php`. Klaim di halaman ini hanya fitur yang sudah ada di siakad; ekspor ke e-Rapor dan RDM belum disebut karena belum dibuat. Sesuaikan kalimatnya kalau perlu.

Tangkapan layar di `public/images/produk/` diambil dari sekolah demo (`php artisan siakad:demo`), jadi tidak berisi data sekolah atau siswa sungguhan. Kalau tampilan aplikasi berubah, ambil ulang dari sekolah demo dengan ukuran yang sama: `dashboard.jpg` dan `input-nilai.jpg` 1366 x 860, `orang-tua-hp.jpg` 390 x 780 dengan skala 2.
