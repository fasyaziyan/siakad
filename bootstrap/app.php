<?php

use App\Http\Middleware\AreaPengelola;
use App\Http\Middleware\BacaSaja;
use App\Http\Middleware\CatatAkses;
use App\Http\Middleware\EnsureBendahara;
use App\Http\Middleware\EnsureJadwalAktif;
use App\Http\Middleware\EnsureModulAktif;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSiswaAktif;
use App\Http\Middleware\EnsureWaliKelas;
use App\Http\Middleware\TentukanSekolah;
use App\Http\Middleware\WajibDuaLangkah;
use App\Http\Middleware\WajibGantiPassword;
use App\Models\LogError;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'wali' => EnsureWaliKelas::class,
            'jadwal.aktif' => EnsureJadwalAktif::class,
            'siswa.aktif' => EnsureSiswaAktif::class,
            'area.pengelola' => AreaPengelola::class,
            'modul' => EnsureModulAktif::class,
            'catat' => CatatAkses::class,
            'bendahara' => EnsureBendahara::class,
            'pengelola.dua_langkah' => WajibDuaLangkah::class,
        ]);

        // Sekolah ditentukan dari alamat sebelum login dan route model binding,
        // supaya user, guru, siswa dan semua data lain hanya dicari di sekolah itu.
        $middleware->web(append: [TentukanSekolah::class, WajibGantiPassword::class, BacaSaja::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, TentukanSekolah::class);

        // Cek role, wali kelas dan jadwal sebelum route model binding, supaya
        // role lain mendapat 403 (bukan 404) dan tidak bisa menebak id yang ada.
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureJadwalAktif::class);
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureWaliKelas::class);
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureRole::class);
        $middleware->appendToPriorityList(EnsureRole::class, EnsureBendahara::class);

        // Dulu RedirectIfAuthenticated mengarahkan user yang sudah login ke "/".
        // Halaman pengelola punya login dan berandanya sendiri.
        $middleware->redirectUsersTo(fn (Request $request) => TentukanSekolah::areaPengelola($request) ? route('pengelola.index') : '/');
        $middleware->redirectGuestsTo(fn (Request $request) => TentukanSekolah::areaPengelola($request) ? route('pengelola.login') : route('login'));

        // Diisi JS (resources/js/layout.js) untuk mengingat sidebar yang diciutkan,
        // jadi tidak dienkripsi. Isinya hanya "1" atau "0".
        $middleware->encryptCookies(except: ['sidebar_ciut']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Error yang dilaporkan (bukan 404, 403, validasi, dst.) juga dicatat di
        // tabel log_error untuk menu Error di halaman pengelola.
        $exceptions->report(function (Throwable $e) {
            LogError::catat($e);
        });
    })->create();
