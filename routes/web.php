<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CatatanPerubahanController;
use App\Http\Controllers\EkstrakurikulerController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ERaporController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\JenisTagihanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KokurikulerController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\LanggananController;
use App\Http\Controllers\LogAksesController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MapelController;
use App\Http\Controllers\MasukPengelolaController;
use App\Http\Controllers\MataPelajaranController;
use App\Http\Controllers\ModulController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\OrangTuaController;
use App\Http\Controllers\OrtuController;
use App\Http\Controllers\NotifikasiOrtuController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PengaturanRaporController;
use App\Http\Controllers\RaporKelasController;
use App\Http\Controllers\PersiapanController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\Pengelola\DataSekolahController;
use App\Http\Controllers\Pengelola\DuaLangkahController;
use App\Http\Controllers\Pengelola\ErrorController;
use App\Http\Controllers\Pengelola\LoginController as PengelolaLoginController;
use App\Http\Controllers\Pengelola\MasukSekolahController;
use App\Http\Controllers\Pengelola\SekolahController as PengelolaSekolahController;
use App\Http\Controllers\Pengelola\TagihanController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\TabunganController;
use App\Http\Controllers\TingkatController;
use App\Http\Controllers\WaliController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by bootstrap/app.php within a group which
| contains the "web" middleware group. Now create something great!
|
*/



// Login satu form untuk admin, guru dan siswa (email, NISN atau NIP).
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
// Tamu yang membuka halaman lain diarahkan ke route('login'). Dulu /login
// menampilkan form bawaan Laravel UI yang mengirim ke route yang tidak ada;
// sekarang sama dengan halaman login di "/".
Route::get('/', function () {
    return view('layout.login');
});
Route::get('/login', function () {
    return view('layout.login');
})->name('login');
Route::post('/postlogin',[LoginController::class, 'postlogin'])->name('postlogin');
// Kebijakan privasi, untuk tamu juga. 404 sampai SIAKAD_PRIVASI_TERBIT=true.
Route::get('/privasi', \App\Http\Controllers\PrivasiController::class)->name('privasi');

/*
| Hak akses per role. Setiap grup memakai `auth:user,guru,siswa` (tamu
| diarahkan ke login) lalu `role:...` (role lain mendapat 403).
| Nama dan URL route tidak berubah. Parameter seperti {siswa} dan {kelas}
| memakai route model binding: id yang tidak ada menjadi 404.
*/

// Semua peran: ganti password sendiri. Akun dengan password dari admin
// diarahkan ke sini dulu (WajibGantiPassword).
Route::middleware(['auth:user,guru,siswa,ortu', 'role:user,guru,siswa,ortu'])->group(function () {
    Route::get('/ganti-password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::post('/ganti-password', [PasswordController::class, 'update'])->name('password.update');
});

// Foto profil siswa dan guru (disimpan di luar public). Siapa yang boleh
// melihat dicek di FotoController.
Route::middleware(['auth:user,guru,siswa,ortu', 'role:user,guru,siswa,ortu'])->prefix('foto')->name('foto.')->group(function () {
    Route::get('/siswa/{siswa}', [FotoController::class, 'siswa'])->name('siswa');
    Route::get('/guru/{guru}', [FotoController::class, 'guru'])->name('guru');
});

// Admin dan guru: dashboard yang sama, isinya dibedakan di view.
Route::middleware(['auth:user,guru,siswa', 'role:user,guru'])->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/perhatian', [HomeController::class, 'perhatian'])->name('perhatian');
    Route::get('/home', [HomeController::class, 'index'])->name('home');
});

// Admin dan guru pembina: anggota ekstrakurikuler dengan predikat dan
// keterangannya. Guru hanya kegiatan yang dia bina (dicek di controller), dan
// hanya bisa mengubah saat jadwal input nilai aktif.
Route::middleware(['auth:user,guru,siswa', 'role:user,guru'])->prefix('ekstrakurikuler')->name('ekskul.')->group(function () {
    Route::get('/anggota/{ekstrakurikuler}', [EkstrakurikulerController::class, 'anggota'])->name('anggota');
    Route::post('/anggota/{ekstrakurikuler}', [EkstrakurikulerController::class, 'simpanAnggota'])->name('simpan_anggota');
    Route::post('/anggota/{ekstrakurikuler}/tambah', [EkstrakurikulerController::class, 'tambahAnggota'])->name('tambah_anggota');
});

// Admin dan guru koordinator: capaian kokurikuler tiap siswa. Guru hanya
// kegiatan yang dia koordinasi (dicek di controller), dan hanya bisa mengubah
// saat jadwal input nilai aktif.
Route::middleware(['auth:user,guru,siswa', 'role:user,guru'])->prefix('kokurikuler')->name('kokurikuler.')->group(function () {
    Route::get('/nilai/{kokurikuler}', [KokurikulerController::class, 'nilai'])->name('nilai');
    Route::post('/nilai/{kokurikuler}', [KokurikulerController::class, 'simpanNilai'])->name('simpan_nilai');
});

// Admin dan wali kelas: kelengkapan rapor satu kelas, cetak satu kelas dan
// leger. Wali hanya kelas yang dia walikan (dicek di controller).
Route::middleware(['auth:user,guru,siswa', 'role:user,guru'])->prefix('rapor-kelas')->name('rapor_kelas.')->group(function () {
    Route::get('/{kelas}', [RaporKelasController::class, 'show'])->name('show');
    Route::get('/{kelas}/cetak', [RaporKelasController::class, 'cetak'])->middleware('catat:cetak_rapor_kelas,kelas')->name('cetak');
    Route::get('/{kelas}/leger', [RaporKelasController::class, 'leger'])->middleware('catat:unduh_leger,kelas')->name('leger');
});

// Admin dan guru mapel: mengisi format nilai dari e-Rapor. Guru hanya mapel
// yang dia ajar (dicek di controller). Tidak bergantung pada jadwal input
// nilai, karena nilai hanya dibaca.
Route::middleware(['auth:user,guru,siswa', 'role:user,guru'])->prefix('erapor')->name('erapor.')->group(function () {
    Route::get('/{mapel}', [ERaporController::class, 'index'])->name('index');
    Route::post('/{mapel}', [ERaporController::class, 'unggah'])->name('unggah');
    Route::get('/{mapel}/{token}', [ERaporController::class, 'pratinjau'])->name('pratinjau');
    Route::post('/{mapel}/{token}', [ERaporController::class, 'pasangkan'])->name('pasangkan');
    Route::get('/{mapel}/{token}/unduh', [ERaporController::class, 'unduh'])->name('unduh');
});

// Presensi harian (modul presensi): admin semua kelas, wali kelas kelasnya,
// guru piket semua kelas (dicek di controller). Tidak bergantung pada jadwal
// input nilai.
Route::middleware(['auth:user,guru,siswa', 'role:user,guru', 'modul:presensi'])->prefix('presensi')->name('presensi.')->group(function () {
    Route::get('/', [PresensiController::class, 'index'])->name('index');
    Route::get('/kelas/{kelas}', [PresensiController::class, 'isi'])->name('isi');
    Route::post('/kelas/{kelas}', [PresensiController::class, 'simpan'])->name('simpan');
    Route::post('/kelas/{kelas}/hapus', [PresensiController::class, 'hapus'])->name('hapus');
    Route::get('/kelas/{kelas}/rekap', [PresensiController::class, 'rekap'])->name('rekap');
});

// Papan pengumuman guru dan siswa (modul pengumuman). Yang tampil hanya yang
// ditujukan ke mereka (dicek di controller).
Route::middleware(['auth:user,guru,siswa', 'role:guru,siswa', 'siswa.aktif', 'modul:pengumuman'])->prefix('papan-pengumuman')->name('pengumuman.')->group(function () {
    Route::get('/', [PengumumanController::class, 'papan'])->name('papan');
    Route::get('/{pengumuman}', [PengumumanController::class, 'baca'])->name('baca');
});

// Orang tua (guard ortu, modul ortu): anak yang tertaut ke akunnya saja
// (dicek di controller).
Route::middleware(['auth:ortu', 'role:ortu', 'modul:ortu'])->prefix('ortu')->name('ortu.')->group(function () {
    Route::get('/', [OrtuController::class, 'index'])->name('index');
    Route::get('/anak/{siswa}', [OrtuController::class, 'anak'])->name('anak');
    Route::get('/anak/{siswa}/rapor/{id_kuri}', [OrtuController::class, 'rapor'])->middleware('catat:lihat_rapor,siswa')->name('rapor');
    Route::get('/anak/{siswa}/rapor/{id_kuri}/cetak', [OrtuController::class, 'cetak'])->middleware('catat:cetak_rapor,siswa')->name('cetak');
    Route::get('/pengumuman/{pengumuman}', [OrtuController::class, 'pengumuman'])->name('pengumuman');
    // Kuitansi anak (modul keuangan).
    Route::get('/anak/{siswa}/kuitansi/{pembayaran}', [OrtuController::class, 'kuitansi'])->whereNumber('pembayaran')->middleware('modul:keuangan')->name('kuitansi');
    // Bukti tabungan anak (modul tabungan).
    Route::get('/anak/{siswa}/tabungan/{tabungan}', [OrtuController::class, 'buktiTabungan'])->whereNumber('tabungan')->middleware('modul:tabungan')->name('bukti_tabungan');
    // Notifikasi orang tua (modul notifikasi).
    Route::prefix('notifikasi')->name('notifikasi.')->middleware('modul:notifikasi')->group(function () {
        Route::get('/', [NotifikasiOrtuController::class, 'index'])->name('index');
        Route::get('/{notifikasi}/buka', [NotifikasiOrtuController::class, 'buka'])->whereNumber('notifikasi')->name('buka');
        Route::post('/baca-semua', [NotifikasiOrtuController::class, 'bacaSemua'])->name('baca_semua');
        Route::post('/pengaturan', [NotifikasiOrtuController::class, 'simpan'])->name('simpan');
        Route::post('/kirim-ulang', [NotifikasiOrtuController::class, 'kirimUlang'])->middleware('throttle:3,10')->name('kirim_ulang');
        Route::post('/push', [NotifikasiOrtuController::class, 'simpanPush'])->middleware('throttle:20,1')->name('push.simpan');
        Route::post('/push/hapus', [NotifikasiOrtuController::class, 'hapusPush'])->name('push.hapus');
        Route::post('/push/hapus-semua', [NotifikasiOrtuController::class, 'hapusSemuaPush'])->name('push.hapus_semua');
    });
});

// Logo sekolah untuk menu dan halaman login (tanpa login).
Route::get('/logo-sekolah', [SekolahController::class, 'logo'])->name('sekolah.logo');

// Manifest aplikasi web halaman orang tua (tanpa login, isinya hanya nama sekolah).
Route::get('/ortu/manifest.webmanifest', [NotifikasiOrtuController::class, 'manifest'])
    ->middleware(['modul:ortu', 'modul:notifikasi'])->name('ortu.manifest');

// Tautan konfirmasi email notifikasi orang tua: tanpa login, cukup tanda
// tangan tautan (dibuka dari aplikasi email, sering di browser lain).
Route::get('/ortu/notifikasi/konfirmasi/{orangTua}/{hash}', [NotifikasiOrtuController::class, 'konfirmasi'])
    ->middleware(['signed', 'throttle:10,1', 'modul:ortu', 'modul:notifikasi'])->whereNumber('orangTua')->name('ortu.notifikasi.konfirmasi');

// Keuangan siswa (modul keuangan): tagihan, pembayaran, kuitansi, tunggakan.
// Admin dan guru yang ditunjuk admin sebagai bendahara (EnsureBendahara).
Route::prefix('keuangan')->name('keuangan.')->middleware(['auth:user,guru,siswa', 'role:user,guru', 'modul:keuangan', 'bendahara'])->group(function () {
    Route::get('/', [KeuanganController::class, 'index'])->name('index');
    Route::get('/kelas/{kelas}', [KeuanganController::class, 'kelas'])->name('kelas');
    Route::get('/siswa/{siswa}', [KeuanganController::class, 'siswa'])->middleware('catat:lihat_keuangan,siswa')->name('siswa');
    Route::get('/siswa/{siswa}/whatsapp', [KeuanganController::class, 'whatsapp'])->name('whatsapp');
    Route::post('/siswa/{siswa}/bayar', [KeuanganController::class, 'bayar'])->name('bayar');
    Route::post('/tagihan/{tagihanSiswa}/potongan', [KeuanganController::class, 'potongan'])->whereNumber('tagihanSiswa')->name('potongan');
    Route::post('/tagihan/{tagihanSiswa}/batal', [KeuanganController::class, 'batalTagihan'])->whereNumber('tagihanSiswa')->name('batal_tagihan');
    Route::get('/pembayaran', [KeuanganController::class, 'pembayaran'])->name('pembayaran');
    Route::get('/pembayaran/excel', [KeuanganController::class, 'unduhPembayaran'])->middleware('catat:unduh_penerimaan')->name('pembayaran.excel');
    Route::get('/pembayaran/{pembayaran}/kuitansi', [KeuanganController::class, 'kuitansi'])->whereNumber('pembayaran')->name('kuitansi');
    Route::post('/pembayaran/{pembayaran}/batal', [KeuanganController::class, 'batalPembayaran'])->whereNumber('pembayaran')->name('batal_pembayaran');
    Route::get('/terbitkan', [KeuanganController::class, 'formTerbitkan'])->name('terbitkan');
    Route::post('/terbitkan', [KeuanganController::class, 'terbitkan'])->name('terbitkan.simpan');
    Route::get('/jenis', [JenisTagihanController::class, 'index'])->name('jenis.index');
    Route::get('/jenis/create', [JenisTagihanController::class, 'create'])->name('jenis.create');
    Route::post('/jenis', [JenisTagihanController::class, 'store'])->name('jenis.store');
    Route::get('/jenis/edit/{jenisTagihan}', [JenisTagihanController::class, 'edit'])->whereNumber('jenisTagihan')->name('jenis.edit');
    Route::post('/jenis/update/{jenisTagihan}', [JenisTagihanController::class, 'update'])->whereNumber('jenisTagihan')->name('jenis.update');
    Route::post('/jenis/aktif/{jenisTagihan}', [JenisTagihanController::class, 'aktif'])->whereNumber('jenisTagihan')->name('jenis.aktif');
});

// Tabungan siswa (modul tabungan): admin dan guru bendahara.
Route::prefix('keuangan/tabungan')->name('tabungan.')->middleware(['auth:user,guru,siswa', 'role:user,guru', 'modul:tabungan', 'bendahara'])->group(function () {
    Route::get('/', [TabunganController::class, 'index'])->name('index');
    Route::get('/kelas/{kelas}', [TabunganController::class, 'kelas'])->name('kelas');
    Route::get('/siswa/{siswa}', [TabunganController::class, 'siswa'])->middleware('catat:lihat_keuangan,siswa')->name('siswa');
    Route::post('/siswa/{siswa}', [TabunganController::class, 'catat'])->name('catat');
    Route::post('/{tabungan}/batal', [TabunganController::class, 'batal'])->whereNumber('tabungan')->name('batal');
    Route::get('/{tabungan}/bukti', [TabunganController::class, 'bukti'])->whereNumber('tabungan')->name('bukti');
});

// Admin (guard user).
Route::middleware(['auth:user,guru,siswa', 'role:user'])->group(function () {
    Route::prefix('kelas')->group(function () {
        Route::get('/', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('/create', [KelasController::class, 'create'])->name('kelas.create');
        Route::post('/', [KelasController::class, 'store'])->name('kelas.store');
        Route::get('/edit/{kelas}', [KelasController::class, 'edit'])->name('kelas.edit');
        Route::post('/update/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
        Route::post('/delete/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
        Route::post('/aktif/{kelas}', [KelasController::class, 'aktif'])->name('kelas.aktif');
        Route::get('/show/{kelas}', [KelasController::class, 'detail_kelas'])->name('kelas.detail_kelas');
        Route::get('/absen/{kelas}', [KelasController::class, 'absen'])->name('kelas.absen');
    });
    Route::prefix('guru')->group(function () {
        Route::get('/', [GuruController::class, 'index'])->name('guru.index');
        Route::get('/create', [GuruController::class, 'create'])->name('guru.create');
        Route::post('/', [GuruController::class, 'store'])->name('guru.store');
        Route::get('/edit/{guru}', [GuruController::class, 'edit'])->name('guru.edit');
        Route::post('/update/{guru}', [GuruController::class, 'update'])->name('guru.update');
        Route::post('/delete/{guru}', [GuruController::class, 'destroy'])->name('guru.destroy');
        Route::post('/aktif/{guru}', [GuruController::class, 'aktif'])->name('guru.aktif');
        Route::post('/reset-password/{guru}', [PasswordController::class, 'resetGuru'])->name('guru.reset_password');
    });

    Route::prefix('mapel')->group(function () {
        Route::get('/', [MapelController::class, 'index'])->name('mapel.index');
        Route::get('/create', [MapelController::class, 'create'])->name('mapel.create');
        Route::post('/', [MapelController::class, 'store'])->name('mapel.store');
        Route::get('/edit/{mapel}', [MapelController::class, 'edit'])->name('mapel.edit');
        Route::post('/update/{mapel}', [MapelController::class, 'update'])->name('mapel.update');
        Route::post('/delete/{mapel}', [MapelController::class, 'destroy'])->name('mapel.destroy');
        Route::post('/aktif/{mapel}', [MapelController::class, 'aktif'])->name('mapel.aktif');
        // Semua mapel satu kelas sekaligus: centang mapel dan pilih gurunya.
        Route::get('/kelas/{kelas}', [MapelController::class, 'kelas'])->name('mapel.kelas');
        Route::post('/kelas/{kelas}', [MapelController::class, 'simpanKelas'])->name('mapel.simpan_kelas');
    });

    // Kumpulan halaman yang jarang diubah (App\Support\MenuPengaturan).
    Route::view('/pengaturan', 'pengaturan.index')->name('pengaturan.index');

    // Langkah menyiapkan sekolah baru.
    Route::get('/persiapan', [PersiapanController::class, 'index'])->name('persiapan.index');
    Route::post('/persiapan/tingkat', [PersiapanController::class, 'tingkat'])->name('persiapan.tingkat');
    Route::post('/persiapan/katalog', [PersiapanController::class, 'katalog'])->name('persiapan.katalog');

    // Impor guru dan siswa dari Excel.
    Route::prefix('impor')->name('impor.')->group(function () {
        Route::get('/', [ImporController::class, 'index'])->name('index');
        Route::get('/{jenis}/template', [ImporController::class, 'template'])->name('template');
        Route::post('/{jenis}', [ImporController::class, 'unggah'])->name('unggah');
        Route::get('/{jenis}/pratinjau/{token}', [ImporController::class, 'pratinjau'])->name('pratinjau');
        Route::post('/{jenis}/simpan/{token}', [ImporController::class, 'simpan'])->name('simpan');
        Route::get('/{jenis}/hasil/{token}', [ImporController::class, 'hasil'])->name('hasil');
        Route::get('/{jenis}/password/{token}', [ImporController::class, 'unduhPassword'])->middleware('catat:unduh_password')->name('password');
    });

    // Katalog mata pelajaran sekolah.
    Route::prefix('mata-pelajaran')->name('mata-pelajaran.')->group(function () {
        Route::get('/', [MataPelajaranController::class, 'index'])->name('index');
        Route::get('/create', [MataPelajaranController::class, 'create'])->name('create');
        Route::post('/', [MataPelajaranController::class, 'store'])->name('store');
        Route::get('/edit/{mataPelajaran}', [MataPelajaranController::class, 'edit'])->name('edit');
        Route::post('/update/{mataPelajaran}', [MataPelajaranController::class, 'update'])->name('update');
        Route::post('/aktif/{mataPelajaran}', [MataPelajaranController::class, 'aktif'])->name('aktif');
        Route::post('/delete/{mataPelajaran}', [MataPelajaranController::class, 'destroy'])->name('destroy');
    });

    // Kegiatan ekstrakurikuler dan pembinanya.
    Route::prefix('ekstrakurikuler')->name('ekskul.')->group(function () {
        Route::get('/', [EkstrakurikulerController::class, 'index'])->name('index');
        Route::get('/create', [EkstrakurikulerController::class, 'create'])->name('create');
        Route::post('/', [EkstrakurikulerController::class, 'store'])->name('store');
        Route::get('/edit/{ekstrakurikuler}', [EkstrakurikulerController::class, 'edit'])->name('edit');
        Route::post('/update/{ekstrakurikuler}', [EkstrakurikulerController::class, 'update'])->name('update');
        Route::post('/aktif/{ekstrakurikuler}', [EkstrakurikulerController::class, 'aktif'])->name('aktif');
        Route::post('/delete/{ekstrakurikuler}', [EkstrakurikulerController::class, 'destroy'])->name('destroy');
    });

    // Kegiatan kokurikuler per semester.
    Route::prefix('kokurikuler')->name('kokurikuler.')->group(function () {
        Route::get('/', [KokurikulerController::class, 'index'])->name('index');
        Route::get('/create', [KokurikulerController::class, 'create'])->name('create');
        Route::post('/', [KokurikulerController::class, 'store'])->name('store');
        Route::get('/edit/{kokurikuler}', [KokurikulerController::class, 'edit'])->name('edit');
        Route::post('/update/{kokurikuler}', [KokurikulerController::class, 'update'])->name('update');
        Route::post('/delete/{kokurikuler}', [KokurikulerController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('kurikulum')->group(function () {
        Route::get('/', [KurikulumController::class, 'index'])->name('kurikulum.index');
        Route::get('/create', [KurikulumController::class, 'create'])->name('kurikulum.create');
        Route::post('/', [KurikulumController::class, 'store'])->name('kurikulum.store');
        Route::get('/edit/{kurikulum}', [KurikulumController::class, 'edit'])->name('kurikulum.edit');
        Route::post('/update/{kurikulum}', [KurikulumController::class, 'update'])->name('kurikulum.update');
        Route::post('/delete/{kurikulum}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');
    });

    Route::prefix('siswa')->group(function () {
        Route::get('/', [SiswaController::class, 'index'])->name('siswa.index');
        Route::get('/create', [SiswaController::class, 'create'])->name('siswa.create');
        Route::post('/', [SiswaController::class, 'store'])->name('siswa.store');
        Route::get('/edit/{siswa}', [SiswaController::class, 'edit'])->middleware('catat:lihat_siswa,siswa')->name('siswa.edit');
        Route::get('/salinan/{siswa}', [SiswaController::class, 'salinan'])->middleware('catat:unduh_salinan_siswa,siswa')->name('siswa.salinan');
        Route::post('/update/{siswa}', [SiswaController::class, 'update'])->name('siswa.update');
        Route::post('/delete/{siswa}', [SiswaController::class, 'destroy'])->name('siswa.destroy');
        Route::get('/pindah/{siswa}', [SiswaController::class, 'pindah'])->name('siswa.pindah');
        Route::post('/pindah/{siswa}', [SiswaController::class, 'simpan_pindah'])->name('siswa.simpan_pindah');
        // Lulus atau keluar, dan membatalkannya.
        Route::get('/status/{siswa}', [SiswaController::class, 'status'])->name('siswa.status');
        Route::post('/status/{siswa}', [SiswaController::class, 'simpan_status'])->name('siswa.simpan_status');
        Route::post('/aktifkan/{siswa}', [SiswaController::class, 'aktifkan'])->name('siswa.aktifkan');
        Route::post('/reset-password/{siswa}', [PasswordController::class, 'resetSiswa'])->name('siswa.reset_password');
    });

    // Halaman Akhir Semester: tutup input nilai, siapkan semester berikutnya,
    // tutup semester (kunci rapot) dan kenaikan kelas.
    Route::prefix('semester')->group(function () {
        Route::get('/', [SemesterController::class, 'index'])->name('semester.index');
        Route::post('/tutup-input', [SemesterController::class, 'tutupInput'])->name('semester.tutup_input');
        Route::post('/siapkan', [SemesterController::class, 'siapkan'])->name('semester.siapkan');
        Route::post('/tutup', [SemesterController::class, 'tutup'])->name('semester.tutup');
        Route::post('/kenaikan/selesai', [SemesterController::class, 'selesaiKenaikan'])->name('semester.selesai_kenaikan');
        Route::get('/kenaikan', [SemesterController::class, 'kenaikan'])->name('semester.kenaikan');
        Route::post('/kenaikan', [SemesterController::class, 'simpanKenaikan'])->name('semester.simpan_kenaikan');
    });

    // Log akses data pribadi siswa (siapa melihat, mengubah, mencetak).
    Route::get('/log-akses', [LogAksesController::class, 'index'])->name('log-akses.index');
    Route::get('/log-akses/penyedia', [LogAksesController::class, 'penyedia'])->name('log-akses.penyedia');

    // Yang baru di siakad, per versi.
    Route::get('/catatan-perubahan', CatatanPerubahanController::class)->name('catatan-perubahan');

    // Langganan sekolah dan tagihannya (dibuat pengelola).
    Route::get('/langganan', [LanggananController::class, 'show'])->name('langganan.show');
    Route::get('/langganan/tagihan/{tagihan}/cetak', [LanggananController::class, 'cetak'])->whereNumber('tagihan')->name('langganan.cetak');

    // Identitas sekolah yang sedang dibuka (nama, kop dan kepala sekolah di rapor).
    Route::get('/pengaturan-sekolah', [SekolahController::class, 'edit'])->name('sekolah.edit');
    Route::post('/pengaturan-sekolah', [SekolahController::class, 'update'])->name('sekolah.update');
    Route::post('/pengaturan-sekolah/tampilan', [SekolahController::class, 'tampilan'])->name('sekolah.tampilan');

    // Kriteria ketercapaian (bawaan dan per mata pelajaran) dan batas predikat.
    Route::get('/pengaturan-penilaian', [PenilaianController::class, 'edit'])->name('penilaian.edit');
    Route::post('/pengaturan-penilaian', [PenilaianController::class, 'update'])->name('penilaian.update');

    // Penerbitan rapor per kelas: rapor tampil ke siswa setelah diterbitkan.
    Route::get('/penerbitan-rapor', [RaporKelasController::class, 'index'])->name('rapor_kelas.index');
    Route::get('/penerbitan-rapor/{kelas}/periksa', [RaporKelasController::class, 'periksa'])->name('rapor_kelas.periksa');
    Route::post('/penerbitan-rapor/terbitkan', [RaporKelasController::class, 'terbitkan'])->name('rapor_kelas.terbitkan');
    Route::post('/penerbitan-rapor/batalkan', [RaporKelasController::class, 'batalkan'])->name('rapor_kelas.batalkan');

    // Akun orang tua (modul ortu).
    Route::prefix('orang-tua')->name('orang-tua.')->middleware('modul:ortu')->group(function () {
        Route::get('/', [OrangTuaController::class, 'index'])->name('index');
        Route::post('/buat-dari-siswa', [OrangTuaController::class, 'buatDariSiswa'])->name('buat_dari_siswa');
        Route::get('/hasil/{token}', [OrangTuaController::class, 'hasil'])->name('hasil');
        Route::get('/password/{token}', [OrangTuaController::class, 'unduhPassword'])->middleware('catat:unduh_password')->name('password');
        Route::get('/create', [OrangTuaController::class, 'create'])->name('create');
        Route::post('/', [OrangTuaController::class, 'store'])->name('store');
        Route::get('/edit/{orangTua}', [OrangTuaController::class, 'edit'])->name('edit');
        Route::post('/update/{orangTua}', [OrangTuaController::class, 'update'])->name('update');
        Route::post('/reset-password/{orangTua}', [OrangTuaController::class, 'resetPassword'])->name('reset_password');
        Route::post('/delete/{orangTua}', [OrangTuaController::class, 'destroy'])->name('destroy');
    });

    // Pengumuman sekolah (modul pengumuman).
    Route::prefix('pengumuman')->name('pengumuman.')->middleware('modul:pengumuman')->group(function () {
        Route::get('/', [PengumumanController::class, 'index'])->name('index');
        Route::get('/create', [PengumumanController::class, 'create'])->name('create');
        Route::post('/', [PengumumanController::class, 'store'])->name('store');
        Route::get('/edit/{pengumuman}', [PengumumanController::class, 'edit'])->name('edit');
        Route::post('/update/{pengumuman}', [PengumumanController::class, 'update'])->name('update');
        Route::post('/delete/{pengumuman}', [PengumumanController::class, 'destroy'])->name('destroy');
    });

    // Guru yang ditunjuk sebagai bendahara keuangan siswa.
    Route::post('/keuangan/bendahara', [KeuanganController::class, 'bendahara'])->name('keuangan.bendahara');

    // Modul tambahan yang dipakai sekolah (presensi harian, pengumuman, akun orang tua, keuangan).
    Route::get('/pengaturan-modul', [ModulController::class, 'edit'])->name('modul.edit');
    Route::post('/pengaturan-modul', [ModulController::class, 'update'])->name('modul.update');
    Route::post('/presensi/piket', [PresensiController::class, 'piket'])->middleware('modul:presensi')->name('presensi.piket');

    // Komponen rapor, kolom tambahan, ukuran kertas dan tempat tanda tangan.
    Route::get('/pengaturan-rapor', [PengaturanRaporController::class, 'edit'])->name('pengaturan-rapor.edit');
    Route::post('/pengaturan-rapor', [PengaturanRaporController::class, 'update'])->name('pengaturan-rapor.update');

    Route::prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/create', [AdminController::class, 'create'])->name('admin.create');
        Route::post('/', [AdminController::class, 'store'])->name('admin.store');
        Route::get('/edit/{admin}', [AdminController::class, 'edit'])->name('admin.edit');
        Route::post('/update/{admin}', [AdminController::class, 'update'])->name('admin.update');
        Route::post('/delete/{admin}', [AdminController::class, 'destroy'])->name('admin.destroy');
        Route::post('/reset-password/{admin}', [PasswordController::class, 'resetAdmin'])->name('admin.reset_password');
    });
    Route::prefix('nilai')->group(function () {
        Route::get('/mapels', [NilaiController::class, 'nilaimapel'])->name('nilai.mapel');
        Route::get('/show', [NilaiController::class, 'show'])->name('nilai.show2');
        Route::get('/show/{siswa}', [NilaiController::class, 'shownilaiadmin'])->middleware('catat:lihat_rapor,siswa')->name('nilai.showadmin');
        Route::get('/showmapel/{id_kelas}', [NilaiController::class, 'showmapel'])->name('nilai.showmapel');
        Route::get('/mapel/detail/{mapel}', [NilaiController::class, 'showmapel_detail'])->name('nilai.showmapel_detail');
        Route::post('/kunci/{siswa}', [NilaiController::class, 'kunci_rapot'])->name('nilai.kunci');
        Route::post('/buka/{siswa}', [NilaiController::class, 'buka_rapot'])->name('nilai.buka');
        Route::post('/koreksi/{siswa}', [NilaiController::class, 'koreksi_rapot'])->name('nilai.koreksi');
        Route::get('/jadwal', [NilaiController::class, 'jadwal'])->name('nilai.jadwal');
        Route::post('/jadwal', [NilaiController::class, 'store_jadwal'])->name('jadwal.store');
        Route::post('/jadwal/update/{jadwal}', [NilaiController::class, 'update_jadwal'])->name('jadwal.update');
        Route::post('/jadwal/delete/{jadwal}', [NilaiController::class, 'delete_jadwal'])->name('jadwal.delete');
    });
    Route::prefix('tingkat')->group(function () {
        Route::get('/', [TingkatController::class, 'index'])->name('tingkat.index');
        Route::get('/create', [TingkatController::class, 'create'])->name('tingkat.create');
        Route::post('/', [TingkatController::class, 'store'])->name('tingkat.store');
        Route::get('/edit/{tingkat}', [TingkatController::class, 'edit'])->name('tingkat.edit');
        Route::post('/update/{tingkat}', [TingkatController::class, 'update'])->name('tingkat.update');
        Route::post('/delete/{tingkat}', [TingkatController::class, 'destroy'])->name('tingkat.destroy');
    });
});

// Guru, termasuk wali kelas (guard guru).
Route::middleware(['auth:user,guru,siswa', 'role:guru'])->group(function () {
    Route::get('/profileguru', [GuruController::class, 'profile'])->name('profile.gur');
    // Ekstrakurikuler yang dibina guru ini.
    Route::get('/ekskul-saya', [EkstrakurikulerController::class, 'saya'])->name('ekskul.saya');
    // Kokurikuler yang dikoordinasi guru ini.
    Route::get('/kokurikuler-saya', [KokurikulerController::class, 'saya'])->name('kokurikuler.saya');
    // Alamat lama ganti password guru.
    Route::redirect('/guru/change_password', '/ganti-password')->name('guru.change_password');

    // Mapel yang diajar. Akses per mapel dicek di MapelPolicy,
    // dan input nilai hanya saat ada jadwal aktif.
    Route::prefix('rapot')->group(function () {
        Route::get('/mapel', [GuruController::class, 'raport'])->name('raport.mapel');
        Route::middleware('jadwal.aktif')->group(function () {
            Route::get('/mapel/{mapel}', [NilaiController::class, 'shownilai'])->name('nilai.show');
            Route::post('/mapel/create', [NilaiController::class, 'store'])->name('nilai.store');
            // Tujuan pembelajaran mapel ini di semester berjalan.
            Route::post('/mapel/{mapel}/tujuan', [NilaiController::class, 'simpanTujuan'])->name('nilai.tujuan');
            Route::post('/update', [NilaiController::class, 'update'])->name('nilai.update');
        });
    });

    // Wali kelas. Akses per kelas/siswa dicek di KelasPolicy dan SiswaPolicy.
    Route::prefix('wali')->middleware('wali')->group(function () {
        Route::get('/', [WaliController::class, 'index_rapot'])->name('wali.index_rapot');
        Route::get('/{kelas}', [WaliController::class, 'index_kelas'])->name('wali.index_kelas');
        Route::get('/rapot/{siswa}', [WaliController::class, 'detail_rapot'])->middleware('catat:lihat_rapor,siswa')->name('wali.detail_rapot');
        Route::post('/catatan', [WaliController::class, 'set_catatan'])->middleware('jadwal.aktif')->name('wali.set_catatan');
        Route::get('/cetak/{siswa}', [WaliController::class, 'cetak'])->middleware('catat:cetak_rapor,siswa')->name('wali.cetak');
        Route::get('/profil/{siswa}', [WaliController::class, 'profil_siswa'])->middleware('catat:lihat_siswa,siswa')->name('wali.profil_siswa');
    });
});

// Siswa (guard siswa). Data selalu diambil dari siswa yang login, bukan dari URL.
// Siswa yang sudah lulus atau keluar dikeluarkan dari sesinya (siswa.aktif).
Route::middleware(['auth:user,guru,siswa', 'role:siswa', 'siswa.aktif'])->group(function () {
    Route::get('/dashboard2', [HomeController::class, 'index_siswa'])->name('dashboard2');
    Route::prefix('siswa')->group(function () {
        Route::get('/profil', [SiswaController::class, 'profile'])->name('siswa.profile');
        Route::get('/rapot', [SiswaController::class, 'index_rapot'])->name('siswa.index_rapot');
        Route::get('/rapot/{id_kuri}', [SiswaController::class, 'rapot_detail'])->name('siswa.rapot_detail');
        Route::get('/rapot_cetak/{id_kuri}', [SiswaController::class, 'rapot_cetak'])->name('siswa.rapot_cetak');
    });
    Route::get('/presensi-saya', [PresensiController::class, 'siswa'])->middleware('modul:presensi')->name('presensi.siswa');
    // Tagihan dan kuitansi siswa sendiri (modul keuangan).
    Route::get('/tagihan-saya', [KeuanganController::class, 'saya'])->middleware('modul:keuangan')->name('keuangan.saya');
    Route::get('/tagihan-saya/kuitansi/{pembayaran}', [KeuanganController::class, 'kuitansiSaya'])->whereNumber('pembayaran')->middleware('modul:keuangan')->name('keuangan.kuitansi_saya');
    // Tabungan siswa sendiri (modul tabungan).
    Route::get('/tabungan-saya', [TabunganController::class, 'saya'])->middleware('modul:tabungan')->name('tabungan.saya');
    Route::get('/tabungan-saya/bukti/{tabungan}', [TabunganController::class, 'buktiSaya'])->whereNumber('tabungan')->middleware('modul:tabungan')->name('tabungan.bukti_saya');
});

/*
| Pengelola siakad (super admin): semua sekolah, di /pengelola. Kalau
| SIAKAD_HOST_PENGELOLA diisi, hanya terbuka di alamat itu. Akun dibuat
| dengan `php artisan siakad:pengelola`.
*/
Route::prefix('pengelola')->name('pengelola.')->middleware('area.pengelola')->group(function () {
    Route::middleware('guest:pengelola')->group(function () {
        Route::get('/login', [PengelolaLoginController::class, 'form'])->name('login');
        Route::post('/login', [PengelolaLoginController::class, 'login'])->name('login.post');
        // Langkah kedua: kode dari aplikasi authenticator.
        Route::get('/login/kode', [DuaLangkahController::class, 'kode'])->name('login.kode');
        Route::post('/login/kode', [DuaLangkahController::class, 'cekKode'])->name('login.kode.post');
    });

    // Pengelola tanpa verifikasi dua langkah hanya bisa membuka Keamanan Akun.
    Route::middleware(['auth:pengelola', 'pengelola.dua_langkah'])->group(function () {
        Route::post('/logout', [PengelolaLoginController::class, 'logout'])->name('logout');
        Route::get('/keamanan', [DuaLangkahController::class, 'atur'])->name('keamanan');
        Route::post('/keamanan/dua-langkah', [DuaLangkahController::class, 'aktifkan'])->name('keamanan.aktifkan');
        Route::get('/', [PengelolaSekolahController::class, 'index'])->name('index');
        Route::get('/log', [PengelolaSekolahController::class, 'log'])->name('log');
        Route::get('/error', [ErrorController::class, 'index'])->name('error');
        Route::get('/privasi', [\App\Http\Controllers\PrivasiController::class, 'pratinjau'])->name('privasi');
        Route::get('/tagihan', [TagihanController::class, 'index'])->name('tagihan');
        Route::get('/tagihan/{tagihan}/cetak', [TagihanController::class, 'cetak'])->whereNumber('tagihan')->name('tagihan.cetak');
        Route::post('/tagihan/{tagihan}/lunas', [TagihanController::class, 'lunas'])->whereNumber('tagihan')->name('tagihan.lunas');
        Route::post('/tagihan/{tagihan}/batal', [TagihanController::class, 'batal'])->whereNumber('tagihan')->name('tagihan.batal');
        Route::post('/error/selesai', [ErrorController::class, 'selesaiSemua'])->name('error.selesai-semua');
        Route::post('/error/{error}/selesai', [ErrorController::class, 'selesai'])->whereNumber('error')->name('error.selesai');
        Route::get('/sekolah/baru', [PengelolaSekolahController::class, 'create'])->name('sekolah.create');
        Route::post('/sekolah', [PengelolaSekolahController::class, 'store'])->name('sekolah.store');
        Route::get('/sekolah/{sekolah}', [PengelolaSekolahController::class, 'show'])->name('sekolah.show');
        Route::get('/sekolah/{sekolah}/ubah', [PengelolaSekolahController::class, 'edit'])->name('sekolah.edit');
        Route::put('/sekolah/{sekolah}', [PengelolaSekolahController::class, 'update'])->name('sekolah.update');
        Route::post('/sekolah/{sekolah}/status', [PengelolaSekolahController::class, 'status'])->name('sekolah.status');
        Route::post('/sekolah/{sekolah}/admin/{admin}/password', [PengelolaSekolahController::class, 'passwordAdmin'])
            ->whereNumber('admin')->name('sekolah.password-admin');
        Route::post('/sekolah/{sekolah}/masuk', MasukSekolahController::class)->name('sekolah.masuk');
        Route::post('/sekolah/{sekolah}/ekspor', [DataSekolahController::class, 'ekspor'])->name('sekolah.ekspor');
        Route::post('/sekolah/{sekolah}/hapus-data', [DataSekolahController::class, 'hapus'])->name('sekolah.hapus-data');
        Route::put('/sekolah/{sekolah}/langganan', [TagihanController::class, 'langganan'])->name('sekolah.langganan');
        Route::post('/sekolah/{sekolah}/tagihan', [TagihanController::class, 'store'])->name('sekolah.tagihan');
    });
});

// Di alamat sekolah: tautan sekali pakai dari halaman pengelola untuk masuk
// sebagai admin, dan tombol Selesai di spanduk bantuan.
Route::get('/masuk-pengelola/{token}', [MasukPengelolaController::class, 'masuk'])
    ->middleware('throttle:10,1')->name('masuk-pengelola');
Route::post('/masuk-pengelola/selesai', [MasukPengelolaController::class, 'selesai'])
    ->middleware(['auth:user', 'role:user'])->name('masuk-pengelola.selesai');
