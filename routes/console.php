<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dipindah dari app/Console/Kernel.php (dihapus sejak struktur Laravel 11+).
Schedule::command('update:status')->everyMinute();
