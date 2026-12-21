<?php

namespace App\Providers;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Observers\JadwalObserver;
use App\Observers\SiswaObserver;
use App\Policies\KelasPolicy;
use App\Policies\MapelPolicy;
use App\Policies\SiswaPolicy;
use App\Support\SekolahAktif;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Sekolah yang sedang dibuka: satu per request.
        $this->app->scoped(SekolahAktif::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama bulan dan hari di semua tanggal (translatedFormat, diffForHumans)
        // berbahasa Indonesia, apa pun APP_LOCALE untuk pesan validasi.
        Carbon::setLocale('id');

        // Dipindah dari EventServiceProvider (dihapus sejak struktur Laravel 11+).
        Jadwal::observe(JadwalObserver::class);
        // Log akses data pribadi siswa (UU PDP).
        Siswa::observe(SiswaObserver::class);

        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(Mapel::class, MapelPolicy::class);
        Gate::policy(Siswa::class, SiswaPolicy::class);

        // Identitas sekolah yang sedang dibuka untuk layout, login dan cetakan.
        View::composer(['layout.*', 'rapot.cetak', 'rapot.cetak_kelas', 'rapot._isi_cetak', 'admin_new.absen'], function ($view) {
            $view->with('sekolahIni', SekolahAktif::get());
        });
    }
}
