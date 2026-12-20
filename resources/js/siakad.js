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
                title: 'Password awal akun',
                html: 'Login: <b>' + escapeHtml(pesan.email) + '</b><br>' +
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
        // Tombol konfirmasi merah: aksinya menghapus atau tidak bisa dibatalkan.
        customClass: { confirmButton: 'swal2-bahaya' },
        reverseButtons: true,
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
export function tombolAksi({ ubah, lain = [], hapus } = {}) {
    let html = '';
    if (ubah) {
        html += `<a href="${escapeHtml(ubah)}" class="btn btn-ghost btn-sm btn-square" title="Ubah" aria-label="Ubah"><span class="icon-[lucide--pencil] size-4"></span></a>`;
    }
    lain.forEach(({ url, judul, ikon }) => {
        html += `<a href="${escapeHtml(url)}" class="btn btn-ghost btn-sm btn-square" title="${escapeHtml(judul)}" aria-label="${escapeHtml(judul)}"><span class="${escapeHtml(ikon)} size-4"></span></a>`;
    });
    if (hapus) {
        html += `<a href="#" class="btn btn-ghost btn-sm btn-square text-error" title="Hapus" aria-label="Hapus" data-hapus="${escapeHtml(hapus)}"><span class="icon-[lucide--trash-2] size-4"></span></a>`;
    }
    return html ? `<div class="flex justify-center gap-1">${html}</div>` : '';
}

/**
 * Nama di kolom DataTables, ditambah tanda Nonaktif untuk guru, kelas atau
 * mapel yang dinonaktifkan.
 */
export function namaDenganStatus(nama, row) {
    const tanda = row && row.aktif === false ? ' <span class="badge badge-neutral badge-soft badge-sm">Nonaktif</span>' : '';
    return escapeHtml(nama ?? '') + tanda;
}

/**
 * Isi URL route dari Blade, misalnya route('guru.edit', '__id__'), dengan id baris.
 */
export const isiUrl = (pola, id) => pola.replace('__id__', encodeURIComponent(id));

/**
 * Pratinjau foto yang dipilih sebelum form disimpan.
 */
export function pratinjauFoto(input, gambar) {
    document.querySelector(input)?.addEventListener('change', (event) => {
        const file = event.target.files[0];
        const img = document.querySelector(gambar);
        if (!file || !img) {
            return;
        }
        const reader = new FileReader();
        reader.onload = () => {
            img.src = reader.result;
        };
        reader.readAsDataURL(file);
    });
}

window.siakad = { konfirmasiPost, pratinjauFoto, tombolAksi, isiUrl, namaDenganStatus, toast: (judul, icon = 'success') => Toast.fire({ icon, title: judul }) };
