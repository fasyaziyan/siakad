/*
 * Form input nilai guru (guru_new/nilai). Menandai nilai kosong, nilai di
 * bawah kriteria dan nilai di luar 0-100 selagi guru mengetik, lalu memperbarui
 * ringkasan di atas tabel. Server tetap memvalidasi lagi saat disimpan.
 */
export function pasangFormNilai() {
    const form = document.querySelector('[data-form-nilai]');
    if (!form) {
        return;
    }

    const kriteria = Number(form.dataset.kriteria);
    const adaKriteria = form.dataset.kriteria !== '' && !Number.isNaN(kriteria);
    const inputs = Array.from(form.querySelectorAll('input[data-nilai]'));
    const ringkasan = form.querySelector('[data-ringkasan]');

    const keadaan = (input) => {
        const teks = input.value.trim();
        if (teks === '') {
            return 'kosong';
        }
        const angka = Number(teks);
        if (!Number.isInteger(angka) || angka < 0 || angka > 100) {
            return 'salah';
        }
        return adaKriteria && angka < kriteria ? 'kurang' : 'ok';
    };

    const tandai = (input) => {
        const k = keadaan(input);
        input.classList.toggle('nilai-kosong', k === 'kosong');
        input.classList.toggle('nilai-kurang', k === 'kurang');
        input.classList.toggle('is-invalid', k === 'salah' || (input.dataset.errorServer === '1' && input.value === input.defaultValue));
        const baris = input.closest('tr');
        const info = baris?.querySelector('[data-info-nilai]');
        if (info) {
            info.textContent = k === 'kurang' ? `Di bawah kriteria (${kriteria})` : (k === 'salah' ? 'Isi angka bulat 0 sampai 100' : '');
        }
        return k;
    };

    const perbarui = () => {
        const hitung = { kosong: 0, kurang: 0, salah: 0, ok: 0 };
        inputs.forEach((input) => {
            hitung[tandai(input)]++;
        });
        if (ringkasan) {
            ringkasan.querySelector('[data-jumlah="kosong"]').textContent = hitung.kosong;
            ringkasan.querySelector('[data-jumlah="kurang"]').textContent = hitung.kurang;
        }
    };

    inputs.forEach((input) => input.addEventListener('input', perbarui));

    // Enter pindah ke siswa berikutnya, bukan langsung menyimpan form.
    inputs.forEach((input, i) => input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && i < inputs.length - 1) {
            event.preventDefault();
            inputs[i + 1].focus();
            inputs[i + 1].select();
        }
    }));

    perbarui();
}
