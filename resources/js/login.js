// Halaman login: tombol mata untuk melihat password dan pesan gagal masuk.
import Swal from 'sweetalert2';

import { pasangFlash } from './siakad';

window.Swal = Swal;

document.querySelectorAll('[data-lihat-password]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        const input = document.querySelector(tombol.dataset.lihatPassword);
        const lihat = input.type === 'password';
        input.type = lihat ? 'text' : 'password';
        tombol.querySelector('[data-ikon-mata]').classList.toggle('hidden', lihat);
        tombol.querySelector('[data-ikon-mata-tutup]').classList.toggle('hidden', !lihat);
        tombol.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Lihat password');
    });
});

pasangFlash();
