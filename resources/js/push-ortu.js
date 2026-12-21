/*
 * Tombol "Nyalakan notifikasi di HP ini" di halaman Notifikasi orang tua
 * (web push). Mendaftarkan /sw-ortu.js, meminta izin notifikasi, lalu
 * mengirim langganan push ke server. Di iPhone notifikasi baru bisa
 * dinyalakan dari siakad yang sudah ditambahkan ke Layar Utama.
 */
function kunciKeBytes(base64) {
    const pad = '='.repeat((4 - (base64.length % 4)) % 4);
    const biner = atob((base64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(biner, (c) => c.charCodeAt(0));
}

async function kirim(url, data) {
    const respons = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(data),
    });
    if (!respons.ok) {
        throw new Error('Server menolak (' + respons.status + ')');
    }
    return respons.json();
}

export function pasangPushOrtu() {
    const kotak = document.querySelector('[data-push-ortu]');
    if (!kotak) {
        return;
    }
    const pesan = kotak.querySelector('[data-push-pesan]');
    const tombolNyala = kotak.querySelector('[data-push-nyala]');
    const tombolMati = kotak.querySelector('[data-push-mati]');
    const tampil = (teks) => { pesan.textContent = teks; };

    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const dariLayarUtama = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        tampil(ios && !dariLayarUtama
            ? 'Di iPhone: tekan tombol Bagikan lalu "Tambah ke Layar Utama", buka siakad dari ikon itu, lalu nyalakan notifikasi di halaman ini.'
            : 'Browser ini belum mendukung notifikasi. Coba buka siakad di Chrome.');
        return;
    }

    let registrasi = null;
    const segarkan = async () => {
        registrasi = await navigator.serviceWorker.register('/sw-ortu.js', { scope: '/' });
        const langganan = await registrasi.pushManager.getSubscription();
        tombolNyala.hidden = !!langganan;
        tombolMati.hidden = !langganan;
        if (Notification.permission === 'denied') {
            tampil('Notifikasi diblokir di browser ini. Izinkan dulu di pengaturan situs browser, lalu muat ulang halaman.');
            tombolNyala.hidden = true;
        } else {
            tampil(langganan ? 'Notifikasi nyala di HP ini.' : 'Notifikasi belum nyala di HP ini.');
        }
        return langganan;
    };

    tombolNyala.addEventListener('click', async () => {
        tombolNyala.disabled = true;
        try {
            const izin = await Notification.requestPermission();
            if (izin !== 'granted') {
                tampil('Izin notifikasi tidak diberikan.');
                return;
            }
            await navigator.serviceWorker.ready;
            const langganan = await registrasi.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: kunciKeBytes(kotak.dataset.kunci),
            });
            const hasil = await kirim(kotak.dataset.simpan, langganan.toJSON());
            await segarkan();
            tampil(hasil.pesan);
        } catch (e) {
            tampil('Notifikasi gagal dinyalakan: ' + e.message);
        } finally {
            tombolNyala.disabled = false;
        }
    });

    tombolMati.addEventListener('click', async () => {
        tombolMati.disabled = true;
        try {
            const langganan = await registrasi.pushManager.getSubscription();
            if (langganan) {
                await kirim(kotak.dataset.hapus, { endpoint: langganan.endpoint });
                await langganan.unsubscribe();
            }
            await segarkan();
        } catch (e) {
            tampil('Notifikasi gagal dimatikan: ' + e.message);
        } finally {
            tombolMati.disabled = false;
        }
    });

    segarkan().catch((e) => tampil('Notifikasi tidak bisa disiapkan: ' + e.message));
}
