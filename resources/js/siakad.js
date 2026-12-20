/*
 * Perilaku yang dulu disalin di hampir setiap halaman: toast setelah
 * simpan/ubah, popup password awal, dan konfirmasi hapus.
 */
import $ from './jquery-global';
import Swal from 'sweetalert2';

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

const escapeHtml = (teks) => String(teks).replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');

function tampilkan(pesan) {
    switch (pesan.jenis) {
        case 'toast':
            return Toast.fire({ icon: pesan.icon || 'success', title: pesan.judul });
        case 'popup':
            return Swal.fire({
                icon: pesan.icon || 'success',
                title: pesan.judul,
                text: pesan.teks,
                showConfirmButton: !pesan.timer,
                timer: pesan.timer,
            });
        case 'password_awal':
            return Swal.fire({
                icon: 'info',
                title: 'Password awal akun baru',
                html: 'Email: <b>' + escapeHtml(pesan.email) + '</b><br>' +
                    'Password: <b style="font-family: monospace; font-size: 1.2em;">' + escapeHtml(pesan.password) + '</b><br><br>' +
                    'Password ini hanya ditampilkan sekali. Catat dan berikan ke pemilik akun.',
                allowOutsideClick: false,
                confirmButtonText: 'Sudah dicatat',
            });
    }
}

/**
 * Pesan dari session ditulis server sebagai JSON oleh <x-flash /> dan
 * <x-flash-sukses />. Kalau ada beberapa, ditampilkan berurutan.
 */
export function pasangFlash() {
    const daftar = [];
    document.querySelectorAll('script[type="application/json"][data-flash]').forEach((el) => {
        try {
            daftar.push(...JSON.parse(el.textContent));
        } catch (e) {
            // JSON rusak: abaikan, halaman tetap jalan.
        }
    });
    daftar.reduce((sebelum, pesan) => sebelum.then(() => tampilkan(pesan)), Promise.resolve());
}

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content;

/**
 * Minta konfirmasi, lalu kirim POST ke url. Setelah berhasil halaman dimuat ulang.
 */
export function konfirmasiPost(url, opsi = {}) {
    return Swal.fire({
        title: opsi.judul || 'Apakah Anda Yakin?',
        text: opsi.teks || 'Data yang dihapus tidak dapat dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: opsi.tombol || 'Ya, Hapus!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (!result.value) {
            return;
        }
        $.ajax({
            url,
            type: 'POST',
            data: { _token: csrfToken(), _method: 'POST' },
            success() {
                Swal.fire({
                    icon: 'success',
                    title: opsi.berhasil || 'Data Berhasil Dihapus',
                    showConfirmButton: false,
                    timer: 1500,
                });
                setTimeout(() => location.reload(), 1500);
            },
            error(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: opsi.gagal || 'Tidak bisa dihapus',
                    text: (xhr.responseJSON && xhr.responseJSON.message) || opsi.teksGagal || 'Data gagal dihapus.',
                });
            },
        });
    });
}

/**
 * Tombol hapus cukup diberi data-hapus="url-hapus". Untuk tabel DataTables,
 * tombolnya dibuat siakad.tombolAksi().
 */
export function pasangHapus() {
    $(document).on('click', '[data-hapus]', function (event) {
        event.preventDefault();
        konfirmasiPost($(this).attr('data-hapus'));
    });
}

/**
 * HTML tombol ubah dan hapus untuk kolom aksi DataTables. Sama dengan
 * markup tombol yang dulu ditulis ulang di tiap halaman.
 */
export function tombolAksi({ ubah, hapus } = {}) {
    let html = '';
    if (ubah) {
        html += `<a href="${escapeHtml(ubah)}" class="btn btn-warning btn-sm" title="Ubah"><i class="mdi mdi-table-edit"></i></a> `;
    }
    if (hapus) {
        html += `<a href="#" class="btn btn-danger btn-sm" title="Hapus" data-hapus="${escapeHtml(hapus)}"><i class="mdi mdi-delete"></i></a>`;
    }
    return html;
}

/**
 * Isi URL route dari Blade, misalnya route('guru.edit', '__id__'), dengan id baris.
 */
export const isiUrl = (pola, id) => pola.replace('__id__', encodeURIComponent(id));

window.siakad = { konfirmasiPost, tombolAksi, isiUrl, toast: (judul, icon = 'success') => Toast.fire({ icon, title: judul }) };
