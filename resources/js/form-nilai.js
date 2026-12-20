/*
 * Form input nilai guru (guru_new/nilai). Menandai nilai kosong, nilai di
 * bawah kriteria dan nilai di luar 0-100 selagi guru mengetik, menghitung
 * nilai akhir tiap siswa (dengan tujuan pembelajaran: rata-rata nilai TP dan
 * sumatif akhir semester dengan bobot sekolah, seperti
 * App\Support\Penilaian::nilaiAkhir), lalu memperbarui ringkasan di atas
 * tabel dari nilai akhir. Server tetap memvalidasi dan menghitung lagi saat
 * disimpan.
 */
export function pasangFormNilai() {
    const form = document.querySelector('[data-form-nilai]');
    if (!form) {
        return;
    }

    const kriteria = Number(form.dataset.kriteria);
    const adaKriteria = form.dataset.kriteria !== '' && !Number.isNaN(kriteria);
    const pakaiTujuan = form.dataset.bobotTp !== undefined;
    const bobotTp = Number(form.dataset.bobotTp);
    const inputs = Array.from(form.querySelectorAll('input[data-nilai]'));
    const daftarBaris = Array.from(form.querySelectorAll('tr[data-baris]'));
    const ringkasan = form.querySelector('[data-ringkasan]');

    const angka = (input) => {
        const teks = input.value.trim();
        const n = Number(teks);
        return teks === '' || !Number.isInteger(n) || n < 0 || n > 100 ? null : n;
    };

    const keadaan = (input) => {
        const teks = input.value.trim();
        if (teks === '') {
            return 'kosong';
        }
        const n = angka(input);
        if (n === null) {
            return 'salah';
        }
        return adaKriteria && n < kriteria ? 'kurang' : 'ok';
    };

    const tandai = (input) => {
        const k = keadaan(input);
        input.classList.toggle('nilai-kosong', k === 'kosong');
        input.classList.toggle('nilai-kurang', k === 'kurang');
        input.classList.toggle('is-invalid', k === 'salah' || (input.dataset.errorServer === '1' && input.value === input.defaultValue));
        const info = input.parentElement?.querySelector('[data-info-nilai]');
        if (info) {
            info.textContent = k === 'kurang' ? `Di bawah kriteria (${kriteria})` : (k === 'salah' ? 'Isi angka bulat 0 sampai 100' : '');
        }
    };

    const nilaiAkhir = (baris) => {
        if (!pakaiTujuan) {
            const input = baris.querySelector('input[data-nilai]');
            return input ? angka(input) : null;
        }
        const tp = Array.from(baris.querySelectorAll('input[data-tp]')).map(angka).filter((n) => n !== null);
        const sasInput = baris.querySelector('input[data-sas]');
        const sas = sasInput ? angka(sasInput) : null;
        const rata = tp.length ? tp.reduce((a, b) => a + b, 0) / tp.length : null;
        let akhir = null;
        if (rata !== null && sas !== null) {
            akhir = Math.round((rata * bobotTp + sas * (100 - bobotTp)) / 100);
        } else if (rata !== null || sas !== null) {
            akhir = Math.round(rata ?? sas);
        }
        const sel = baris.querySelector('[data-akhir]');
        if (sel) {
            sel.textContent = akhir === null ? '-' : akhir;
        }
        return akhir;
    };

    const perbarui = () => {
        inputs.forEach(tandai);
        const hitung = { kosong: 0, kurang: 0 };
        daftarBaris.forEach((baris) => {
            const akhir = nilaiAkhir(baris);
            if (akhir === null) {
                hitung.kosong++;
            } else if (adaKriteria && akhir < kriteria) {
                hitung.kurang++;
            }
        });
        if (ringkasan) {
            ringkasan.querySelector('[data-jumlah="kosong"]').textContent = hitung.kosong;
            ringkasan.querySelector('[data-jumlah="kurang"]').textContent = hitung.kurang;
        }
    };

    inputs.forEach((input) => input.addEventListener('input', perbarui));

    // Enter pindah ke kotak berikutnya, bukan langsung menyimpan form.
    inputs.forEach((input, i) => input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && i < inputs.length - 1) {
            event.preventDefault();
            inputs[i + 1].focus();
            inputs[i + 1].select();
        }
    }));

    perbarui();
}
