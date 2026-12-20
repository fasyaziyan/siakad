@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Siswa" icon="mdi-account-box" :breadcrumb="['Siswa', 'Home']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Siswa</h4>
        </div>
        <div class="card-body">
            <a class='btn btn-info  btn-gradient-info' href="{{ route('siswa.create') }}"><i
                    class='mdi mdi-plus menu-icon'></i>
                Tambah Siswa</a>
            <br><br>
            <div class="form-inline mb-3">
                <label class="mr-2" for="filter_status">Tampilkan</label>
                <select class="form-control" id="filter_status">
                    <option value="aktif">Siswa aktif</option>
                    <option value="lulus">Lulus</option>
                    <option value="keluar">Keluar</option>
                    <option value="semua">Semua</option>
                </select>
            </div>
            <table class="display cell-border compact" id="table">
                <thead>
                    <tr>
                        <th style="text-align: center;" width="30px"> No </th>
                        <th> Nama </th>
                        <th> Jenis Kelamin </th>
                        <th> Kelas </th>
                        <th> Aksi </th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection
@section('script')
<script type="module">
    $(document).ready(function () {
        const tabel = $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('siswa.index') }}',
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
                    name: 'nama'
                },
                {
                    data: 'jenis_kelamin',
                    name: 'jenis_kelamin'
                },
                {
                    data: (data, type, row, meta) => {
                        const kelas = data.kelas.tingkat.nama_tingkat + '-' + data.kelas.nama_kelas
                        // Siswa lulus atau keluar: kelas terakhirnya.
                        return data.status && data.status !== 'aktif'
                            ? (data.status === 'lulus' ? 'Lulus' : 'Keluar') + ' (' + kelas + ')'
                            : kelas
                    },
                    name: 'kelas.tingkat.nama_tingkat',
                    className: 'text-center'
                }
            ],
            columnDefs: [{
                targets: 4,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.nisn;
                    const aksi = siakad.tombolAksi({ ubah: siakad.isiUrl('{{ route('siswa.edit', '__id__') }}', id) });
                    const lain = `<a href="${siakad.isiUrl('{{ route('siswa.status', '__id__') }}', id)}" class="btn btn-outline-secondary btn-sm" title="Lulus/Keluar"><i class="mdi mdi-school"></i></a> `;
                    return aksi + lain + siakad.tombolAksi({ hapus: siakad.isiUrl('{{ route('siswa.destroy', '__id__') }}', id) });
                }
            }]
        });
        $('#filter_status').on('change', () => tabel.ajax.reload());
    });

</script>
<x-flash />
@endsection
