<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dipindah dari app/Console/Kernel.php (dihapus sejak struktur Laravel 11+).
Schedule::command('update:status')->everyMinute();

// Jam di bawah ini menurut zona waktu bawaan (SIAKAD_ZONA_WAKTU, WIB), bukan
// UTC server, supaya backup dan reset demo jalan malam hari di Indonesia.
$zona = config('siakad.zona_waktu', 'Asia/Jakarta');

// Hapus log akses data pribadi yang sudah lewat masa simpannya
// (config siakad.log_akses_hari).
Schedule::command('model:prune', ['--model' => [\App\Models\LogAkses::class]])->dailyAt('01:30')->timezone($zona);

// Hapus log pengelola yang sudah lewat masa simpannya
// (config siakad.log_pengelola_hari).
Schedule::command('model:prune', ['--model' => [\App\Models\LogPengelola::class]])->dailyAt('01:35')->timezone($zona);

// Email notifikasi orang tua yang menunggu (docs/notifikasi-ortu.md).
Schedule::command('siakad:kirim-notifikasi')->everyMinute()->withoutOverlapping(10);

// Pengingat tagihan orang tua: tiap jam, tiap sekolah diproses pada jam
// SIAKAD_NOTIFIKASI_JAM di zona waktunya sendiri.
Schedule::command('siakad:pengingat-tagihan')->hourly()->withoutOverlapping();

// Hapus notifikasi orang tua yang lebih tua dari SIAKAD_NOTIFIKASI_SIMPAN_HARI.
Schedule::command('model:prune', ['--model' => [\App\Models\Notifikasi::class]])->dailyAt('01:50')->timezone($zona);

// Backup harian database dan data tiap sekolah (docs/operasional.md).
Schedule::command('siakad:backup')->dailyAt('02:00')->timezone($zona)->withoutOverlapping();

// Hapus catatan error yang lebih tua dari 90 hari.
Schedule::command('model:prune', ['--model' => [\App\Models\LogError::class]])->dailyAt('01:40')->timezone($zona);

// Reset sekolah demo tiap malam (docs/demo.md), hanya kalau SIAKAD_DEMO=true.
Schedule::command('siakad:demo')->dailyAt('03:00')->timezone($zona)->when(fn () => (bool) config('siakad.demo.aktif'))->withoutOverlapping();
