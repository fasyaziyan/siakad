<?php

namespace App\Providers;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Observers\JadwalObserver;
use App\Policies\KelasPolicy;
use App\Policies\MapelPolicy;
use App\Policies\SiswaPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dipindah dari EventServiceProvider (dihapus sejak struktur Laravel 11+).
        Jadwal::observe(JadwalObserver::class);

        Gate::policy(Kelas::class, KelasPolicy::class);
        Gate::policy(Mapel::class, MapelPolicy::class);
        Gate::policy(Siswa::class, SiswaPolicy::class);
    }
}
