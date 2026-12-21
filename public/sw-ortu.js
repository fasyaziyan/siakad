/*
 * Service worker notifikasi HP orang tua (web push). Hanya menampilkan
 * notifikasi dan membuka halamannya saat ditekan; tidak menyimpan cache dan
 * tidak mencegat request halaman. Lihat docs/notifikasi-ortu.md.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { judul: 'Siakad', isi: event.data ? event.data.text() : '' };
    }

    event.waitUntil(self.registration.showNotification(data.judul || 'Siakad', {
        body: data.isi || '',
        tag: data.tag || undefined,
        icon: '/images/ikon-192.png',
        badge: '/images/ikon-192.png',
        lang: 'id',
        data: { tautan: data.tautan || '/ortu/notifikasi' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const tautan = new URL(event.notification.data?.tautan || '/ortu/notifikasi', self.location.origin);
    // Hanya membuka alamat sekolah ini sendiri.
    const tujuan = tautan.origin === self.location.origin ? tautan.href : self.location.origin + '/ortu/notifikasi';

    event.waitUntil((async () => {
        const jendela = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const j of jendela) {
            if ('focus' in j && 'navigate' in j) {
                await j.focus();
                return j.navigate(tujuan);
            }
        }
        return self.clients.openWindow(tujuan);
    })());
});
