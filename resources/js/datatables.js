/*
 * DataTables 1.13 dengan kelas daisyUI dan teks bahasa Indonesia untuk
 * semua tabel. Halaman masih bisa menimpa pengaturan tertentu.
 */
import $ from './jquery-global';
import 'datatables.net';

$.extend($.fn.dataTable.ext.classes, {
    sTable: 'dataTable table table-zebra',
    sLengthSelect: 'select select-sm w-20',
    sFilterInput: 'input input-sm w-56',
    sPageButton: 'paginate_button btn btn-sm btn-ghost',
    sPageButtonActive: 'current btn-active !btn-primary',
    sPageButtonDisabled: 'disabled btn-disabled',
});

$.extend(true, $.fn.dataTable.defaults, {
    autoWidth: false,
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
        search: '',
        searchPlaceholder: 'Cari...',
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
