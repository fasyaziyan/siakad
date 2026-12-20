<?php

namespace App\Providers;

use App\Models\Jadwal;
use App\Observers\JadwalObserver;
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
    }
}
