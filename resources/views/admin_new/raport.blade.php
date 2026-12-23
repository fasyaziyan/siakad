@extends('layout.master')
@section('title', 'Siakad | Raport')
@section('content')
<x-page-header judul="Rapot Siswa" icon="icon-[lucide--file-text]" :breadcrumb="['Nilai & rapor', 'Rapor Siswa']" />
<div class="grid gap-6 xl:grid-cols-4">
    <x-card judul="Kriteria dan predikat" keterangan="Kriteria ketercapaian diatur per mata pelajaran, dengan kriteria bawaan untuk yang belum diatur.">
        <a href="{{ route('penilaian.edit') }}" class="btn btn-primary btn-sm w-full">
            <span class="icon-[lucide--sliders-horizontal] size-4"></span> Pengaturan Penilaian
        </a>
    </x-card>
    <x-card judul="Data Rapot Siswa" class="xl:col-span-3">
        <x-slot:aksi>
            <label class="text-sm text-base-content/70" for="filter_status">Tampilkan</label>
            <select class="select select-sm w-36" id="filter_status">
                <option value="aktif">Siswa aktif</option>
                <option value="lulus">Lulus</option>
                <option value="keluar">Keluar</option>
                <option value="semua">Semua</option>
            </select>
        </x-slot:aksi>
        <table class="table" id="table">
            <thead>
                <tr>
                    <th class="w-12 text-center">No</th>
                    <th>Nama</th>
                    <th class="text-center">Kelas</th>
                    <th class="w-40 text-center">Aksi</th>
                </tr>
            </thead>
        </table>
    </x-card>
</div>
@endsection
@section('script')
<script type="module">
    $(document).ready(function () {
        const tabel = $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('nilai.show2') }}',
                data: (d) => { d.status = $('#filter_status').val() },
            },
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: 'nama',
                    name: 'nama',
                    className: 'font-medium'
                },
                {
                    data: (data, type, row, meta) => {
                        const kelas = data.kelas.tingkat.nama_tingkat + '-' + data.kelas.nama_kelas
                        // Siswa lulus atau keluar: kelas terakhirnya.
                        return data.status && data.status !== 'aktif'
                            ? `<span class="badge badge-soft ${data.status === 'lulus' ? 'badge-success' : 'badge-neutral'}">${data.status === 'lulus' ? 'Lulus' : 'Keluar'} (${kelas})</span>`
                            : kelas
                    },
                    name: 'kelas.tingkat.nama_tingkat',
                    className: 'text-center'
                }
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    return `<a href="{{ route('nilai.showadmin', ':id') }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--file-text] size-4"></span>Detail rapot</a>`
                        .replace(':id', encodeURIComponent(row.id_siswa));
                }
            }]
        });
        $('#filter_status').on('change', () => tabel.ajax.reload());
    });

</script>
@endsection
