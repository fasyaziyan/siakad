<?php

namespace App\Support;

use App\Models\PushOrtu;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Kirim web push lewat minishlink/web-push. Dipisah supaya tes bisa
 * menggantinya (app()->instance) tanpa menghubungi layanan push sungguhan.
 */
class PengirimPush
{
    public const TERKIRIM = 'terkirim';
    /** Langganan sudah tidak berlaku (HP mencabut izin atau browser dihapus). */
    public const KADALUARSA = 'kadaluarsa';
    public const GAGAL = 'gagal';

    public static function aktif(): bool
    {
        $kontak = (string) config('siakad.notifikasi.push.kontak');

        return filled(config('siakad.notifikasi.push.publik')) && filled(config('siakad.notifikasi.push.rahasia'))
            && (str_starts_with($kontak, 'mailto:') || str_starts_with($kontak, 'https://'));
    }

    /**
     * Kirim satu payload ke beberapa langganan.
     *
     * @param  iterable<PushOrtu>  $langganan
     * @return array<int, string>  id push_ortu => TERKIRIM, KADALUARSA atau GAGAL
     */
    public function kirim(iterable $langganan, string $payload): array
    {
        // Tanpa ekstensi gmp atau bcmath, library memberi notice "highly
        // recommended" yang di Laravel menjadi exception. Tetap jalan (lebih
        // lambat); docs/notifikasi-ortu.md menyarankan memasang php-gmp.
        $webPush = @new WebPush(['VAPID' => [
            'subject' => (string) config('siakad.notifikasi.push.kontak'),
            'publicKey' => (string) config('siakad.notifikasi.push.publik'),
            'privateKey' => (string) config('siakad.notifikasi.push.rahasia'),
        ]], ['TTL' => 86400, 'urgency' => 'normal'], 10);

        $id = [];
        foreach ($langganan as $l) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $l->endpoint,
                'keys' => ['p256dh' => $l->p256dh, 'auth' => $l->auth],
                'contentEncoding' => 'aes128gcm',
            ]), $payload);
            $id[$l->endpoint] = $l->id;
        }

        $hasil = [];
        foreach ($webPush->flush() as $laporan) {
            $kunci = $id[$laporan->getEndpoint()] ?? null;
            if ($kunci === null) {
                continue;
            }
            $hasil[$kunci] = match (true) {
                $laporan->isSuccess() => self::TERKIRIM,
                $laporan->isSubscriptionExpired() => self::KADALUARSA,
                default => self::GAGAL,
            };
        }

        return $hasil;
    }
}
