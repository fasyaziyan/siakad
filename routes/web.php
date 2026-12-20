<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController as AuthLoginController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MapelController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\RaportController;
use App\Http\Controllers\SiswaController;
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



// Route::get('/', [HomeController::class, 'index1'])->name('login');
// Route::get('/', [AuthLoginController::class, 'showLoginForm'])->name('login');
// Route::post('/', [AuthLoginController::class, 'login'])->name('login');
Route::post('/logout', [AuthLoginController::class, 'logout'])->name('logout');
Route::get('/', function () {
    return view('layout.login');
});
Route::get('/login',function () {
    return view('auth.login');
})->name('login');
Route::post('/postlogin',[LoginController::class, 'postlogin'])->name('postlogin');
Route::get('/logout',[LoginController::class, 'logout'])->name('logout');

/*
| Hak akses per role. Setiap grup memakai `auth:user,guru,siswa` (tamu
| diarahkan ke login) lalu `role:...` (role lain mendapat 403).
| Nama dan URL route tidak berubah.
*/

// Admin dan guru: dashboard yang sama, isinya dibedakan di view.
Route::middleware(['auth:user,guru,siswa', 'role:user,guru'])->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/peringkat', [HomeController::class, 'peringkat'])->name('peringkat');
    Route::get('/home', [HomeController::class, 'index'])->name('home');
});

// Admin (guard user).
Route::middleware(['auth:user,guru,siswa', 'role:user'])->group(function () {
    Route::prefix('kelas')->group(function () {
        Route::get('/', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('/create', [KelasController::class, 'create'])->name('kelas.create');
        Route::post('/', [KelasController::class, 'store'])->name('kelas.store');
        Route::get('/edit/{id_kelas}', [KelasController::class, 'edit'])->name('kelas.edit');
        Route::post('/update/{id_kelas}', [KelasController::class, 'update'])->name('kelas.update');
        Route::post('/delete/{id_kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
        Route::get('/show/{id_kelas}', [KelasController::class, 'detail_kelas'])->name('kelas.detail_kelas');
        Route::get('/absen/{kelas_id}', [KelasController::class, 'absen'])->name('kelas.absen');
    });
    Route::prefix('guru')->group(function () {
        Route::get('/', [GuruController::class, 'index'])->name('guru.index');
        Route::get('/create', [GuruController::class, 'create'])->name('guru.create');
        Route::post('/', [GuruController::class, 'store'])->name('guru.store');
        Route::get('/edit/{nip}', [GuruController::class, 'edit'])->name('guru.edit');
        Route::post('/update/{nip}', [GuruController::class, 'update'])->name('guru.update');
        Route::post('/delete/{nip}', [GuruController::class, 'destroy'])->name('guru.destroy');
    });

    Route::prefix('mapel')->group(function () {
        Route::get('/', [MapelController::class, 'index'])->name('mapel.index');
        Route::get('/create', [MapelController::class, 'create'])->name('mapel.create');
        Route::post('/', [MapelController::class, 'store'])->name('mapel.store');
        Route::get('/edit/{id_mapel}', [MapelController::class, 'edit'])->name('mapel.edit');
        Route::post('/update/{id_mapel}', [MapelController::class, 'update'])->name('mapel.update');
        Route::post('/delete/{id_mapel}', [MapelController::class, 'destroy'])->name('mapel.destroy');
        Route::get('/json', [MapelController::class, 'json'])->name('mapel.json');
    });

    // Modul rapot lama (RaportController).
    Route::prefix('rapot')->group(function () {
        Route::get('/', [RaportController::class, 'index'])->name('raport.index');
        Route::get('/index2', [RaportController::class, 'index2'])->name('raport.index2');
        Route::get('/create', [RaportController::class, 'create'])->name('raport.create');
        Route::get('/create2', [RaportController::class, 'create2'])->name('raport.create2');
        Route::get('/create3', [RaportController::class, 'create3'])->name('raport.create3');
        Route::post('/', [RaportController::class, 'store'])->name('raport.store');
        Route::get('/edit/{id_rapot}', [RaportController::class, 'edit'])->name('raport.edit');
        Route::post('/update/{id_rapot}', [RaportController::class, 'update'])->name('raport.update');
        Route::post('/delete/{id_rapot}', [RaportController::class, 'destroy'])->name('raport.destroy');
        Route::get('/cetak/{id_rapot}', [RaportController::class, 'cetakpdf'])->name('raport.cetakpdf');
        Route::post('/nilaikurang', [RaportController::class, 'nilai_kurang'])->name('raport.nilaikurang');
    });

    Route::prefix('kurikulum')->group(function () {
        Route::get('/', [KurikulumController::class, 'index'])->name('kurikulum.index');
        Route::get('/create', [KurikulumController::class, 'create'])->name('kurikulum.create');
        Route::post('/', [KurikulumController::class, 'store'])->name('kurikulum.store');
        Route::get('/edit/{id_kuri}', [KurikulumController::class, 'edit'])->name('kurikulum.edit');
        Route::post('/update/{id_kuri}', [KurikulumController::class, 'update'])->name('kurikulum.update');
        Route::post('/delete/{id_kuri}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');
    });

    Route::prefix('siswa')->group(function () {
        Route::get('/', [SiswaController::class, 'index'])->name('siswa.index');
        Route::get('/create', [SiswaController::class, 'create'])->name('siswa.create');
        Route::post('/', [SiswaController::class, 'store'])->name('siswa.store');
        Route::get('/edit/{nisn}', [SiswaController::class, 'edit'])->name('siswa.edit');
        Route::post('/update/{nisn}', [SiswaController::class, 'update'])->name('siswa.update');
        Route::post('/delete/{nisn}', [SiswaController::class, 'destroy'])->name('siswa.destroy');
    });

    Route::prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/create', [AdminController::class, 'create'])->name('admin.create');
        Route::post('/', [AdminController::class, 'store'])->name('admin.store');
        Route::get('/edit/{id}', [AdminController::class, 'edit'])->name('admin.edit');
        Route::post('/update/{id}', [AdminController::class, 'update'])->name('admin.update');
        Route::post('/delete/{id}', [AdminController::class, 'destroy'])->name('admin.destroy');
    });
    Route::prefix('nilai')->group(function () {
        Route::get('/mapels', [NilaiController::class, 'nilaimapel'])->name('nilai.mapel');
        Route::get('/show', [NilaiController::class, 'show'])->name('nilai.show2');
        Route::get('/show/{nisn}', [NilaiController::class, 'shownilaiadmin'])->name('nilai.showadmin');
        Route::get('/showmapel/{id_kelas}', [NilaiController::class, 'showmapel'])->name('nilai.showmapel');
        Route::get('/mapel/detail/{id_mapel}', [NilaiController::class, 'showmapel_detail'])->name('nilai.showmapel_detail');
        Route::post('/setkkm', [NilaiController::class, 'setkkm'])->name('nilai.setkkm');
        Route::get('/jadwal', [NilaiController::class, 'jadwal'])->name('nilai.jadwal');
        Route::post('/jadwal', [NilaiController::class, 'store_jadwal'])->name('jadwal.store');
        Route::post('/jadwal/update/{id}', [NilaiController::class, 'update_jadwal'])->name('jadwal.update');
        Route::post('/jadwal/delete/{id}', [NilaiController::class, 'delete_jadwal'])->name('jadwal.delete');
    });
    Route::prefix('tingkat')->group(function () {
        Route::get('/', [TingkatController::class, 'index'])->name('tingkat.index');
        Route::get('/create', [TingkatController::class, 'create'])->name('tingkat.create');
        Route::post('/', [TingkatController::class, 'store'])->name('tingkat.store');
        Route::get('/edit/{id_tingkat}', [TingkatController::class, 'edit'])->name('tingkat.edit');
        Route::post('/update/{id_tingkat}', [TingkatController::class, 'update'])->name('tingkat.update');
        Route::post('/delete/{id_tingkat}', [TingkatController::class, 'destroy'])->name('tingkat.destroy');
    });

    Route::get('/spp', function () {
        return view('spp/index');
    });

    Route::get('/staff', function () {
        return view('staff/index');
    });

    Route::get('/users', function () {
        return view('users/index');
    });

    Route::get('/coba', [RaportController::class, 'coba']);
});

// Guru, termasuk wali kelas (guard guru).
Route::middleware(['auth:user,guru,siswa', 'role:guru'])->group(function () {
    Route::get('/profileguru', [GuruController::class, 'profile'])->name('profile.gur');
    Route::get('/guru/change_password', [GuruController::class, 'change_password'])->name('guru.change_password');

    // Mapel yang diajar. Akses per mapel dicek di MapelPolicy,
    // dan input nilai hanya saat ada jadwal aktif.
    Route::prefix('rapot')->group(function () {
        Route::get('/mapel', [GuruController::class, 'raport'])->name('raport.mapel');
        Route::middleware('jadwal.aktif')->group(function () {
            Route::get('/mapel/{id_mapel}', [NilaiController::class, 'shownilai'])->name('nilai.show');
            Route::post('/mapel/create', [NilaiController::class, 'store'])->name('nilai.store');
            Route::post('/update', [NilaiController::class, 'update'])->name('nilai.update');
        });
    });

    // Wali kelas. Akses per kelas/siswa dicek di KelasPolicy dan SiswaPolicy.
    Route::prefix('wali')->middleware('wali')->group(function () {
        Route::get('/', [WaliController::class, 'index_rapot'])->name('wali.index_rapot');
        Route::get('/{id_kelas}', [WaliController::class, 'index_kelas'])->name('wali.index_kelas');
        Route::get('/rapot/{nisn}', [WaliController::class, 'detail_rapot'])->name('wali.detail_rapot');
        Route::post('/catatan', [WaliController::class, 'set_catatan'])->middleware('jadwal.aktif')->name('wali.set_catatan');
        Route::get('/cetak/{nisn}', [WaliController::class, 'cetak'])->name('wali.cetak');
        Route::get('/profil/{nisn}', [WaliController::class, 'profil_siswa'])->name('wali.profil_siswa');
    });
});

// Siswa (guard siswa). Data selalu diambil dari siswa yang login, bukan dari URL.
Route::middleware(['auth:user,guru,siswa', 'role:siswa'])->group(function () {
    Route::get('/dashboard2', [HomeController::class, 'index_siswa'])->name('dashboard2');
    Route::prefix('siswa')->group(function () {
        Route::get('/profil', [SiswaController::class, 'profile'])->name('siswa.profile');
        Route::get('/rapot', [SiswaController::class, 'index_rapot'])->name('siswa.index_rapot');
        Route::get('/rapot/{id_kuri}', [SiswaController::class, 'rapot_detail'])->name('siswa.rapot_detail');
        Route::get('/rapot_cetak/{id_kuri}', [SiswaController::class, 'rapot_cetak'])->name('siswa.rapot_cetak');
    });
});

// Route::prefix('siswas')->name('siswas.')->group(function () {
//     Route::view('/login', 'page.siswa.login')->name('login');
//     Route::post('/check', [SiswaController::class, 'check'])->name('check');
//     Route::middleware(['auth:siswa'])->group(function () {
//         Route::view('/home', 'page.siswa.home')->name('home');
//         Route::post('/logout', [SiswaController::class, 'logout'])->name('logout');
//     });
// });
// Auth::routes();