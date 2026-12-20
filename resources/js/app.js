/*
 * Aset untuk semua halaman yang memakai layout.master.
 *
 * Library dulu dimuat dari folder public/ dan CDN; sekarang dari npm dan
 * dibundel Vite. Yang dipakai script di halaman dipasang di window, jadi
 * script halaman tidak perlu berubah selain menjadi <script type="module">.
 */
import $ from './jquery-global';
import 'bootstrap';
import PerfectScrollbar from 'perfect-scrollbar';
import 'datatables.net-dt';
import select2 from 'select2';
import 'jquery-datetimepicker';
import Pikaday from 'pikaday';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

select2(window, $);

// Teks DataTables (Show entries, Search, Previous/Next, dst.) dalam bahasa
// Indonesia untuk semua tabel. Halaman masih bisa menimpa teks tertentu.
$.extend(true, $.fn.dataTable.defaults, {
    language: {
        decimal: ',',
        thousands: '.',
        emptyTable: 'Tidak ada data',
        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
        infoFiltered: '(disaring dari _MAX_ data)',
        lengthMenu: 'Tampilkan _MENU_ data',
        loadingRecords: 'Memuat...',
        processing: 'Memproses...',
        search: 'Cari:',
        zeroRecords: 'Data tidak ditemukan',
        paginate: {
            first: 'Pertama',
            last: 'Terakhir',
            next: 'Berikutnya',
            previous: 'Sebelumnya',
        },
        aria: {
            sortAscending: ': urutkan naik',
            sortDescending: ': urutkan turun',
        },
    },
});

window.PerfectScrollbar = PerfectScrollbar;
window.Pikaday = Pikaday;
window.Chart = Chart;
window.Swal = Swal;

// Script tema Purple Admin (sidebar, tombol menu).
import './template/off-canvas';
import './template/hoverable-collapse';
import './template/misc';

import { pasangFlash, pasangHapus } from './siakad';
import { pasangFormNilai } from './form-nilai';

pasangFlash();
pasangHapus();
pasangFormNilai();
