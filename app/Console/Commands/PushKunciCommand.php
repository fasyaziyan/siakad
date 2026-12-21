<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/** Buat kunci VAPID untuk notifikasi HP orang tua (docs/notifikasi-ortu.md). */
class PushKunciCommand extends Command
{
    protected $signature = 'siakad:push-kunci';

    protected $description = 'Buat kunci VAPID untuk notifikasi HP orang tua (web push)';

    public function handle(): int
    {
        if (filled(config('siakad.notifikasi.push.publik'))) {
            $this->warn('SIAKAD_PUSH_PUBLIK sudah diisi. Kalau kuncinya diganti, semua HP orang tua harus menyalakan notifikasi lagi.');
        }

        $kunci = VAPID::createVapidKeys();

        $this->line('Tambahkan baris ini ke .env, lalu jalankan php artisan config:cache:');
        $this->newLine();
        $this->line('SIAKAD_PUSH_PUBLIK='.$kunci['publicKey']);
        $this->line('SIAKAD_PUSH_RAHASIA='.$kunci['privateKey']);
        $this->newLine();
        $this->warn('Jangan bagikan SIAKAD_PUSH_RAHASIA. Simpan juga di luar server, karena kunci baru berarti orang tua harus menyalakan notifikasi HP lagi.');

        return self::SUCCESS;
    }
}
