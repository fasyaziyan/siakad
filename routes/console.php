<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dipindah dari app/Console/Kernel.php (dihapus sejak struktur Laravel 11+).
Schedule::command('update:status')->everyMinute();

// Hapus log akses data pribadi yang sudah lewat masa simpannya
// (config siakad.log_akses_hari).
Schedule::command('model:prune', ['--model' => [\App\Models\LogAkses::class]])->dailyAt('01:30');

// Backup harian database dan data tiap sekolah (docs/operasional.md).
Schedule::command('siakad:backup')->dailyAt('02:00')->withoutOverlapping();

// Hapus catatan error yang lebih tua dari 90 hari.
Schedule::command('model:prune', ['--model' => [\App\Models\LogError::class]])->dailyAt('01:40');

// Reset sekolah demo tiap malam (docs/demo.md), hanya kalau SIAKAD_DEMO=true.
Schedule::command('siakad:demo')->dailyAt('03:00')->when(fn () => (bool) config('siakad.demo.aktif'))->withoutOverlapping();
