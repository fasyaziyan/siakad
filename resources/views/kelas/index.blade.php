@extends('layout.master')
@section('title', 'Siakad | Kelas')
@section('content')
<x-page-header judul="Kelas" icon="mdi-account-card-details" :breadcrumb="['Kelas', 'Home']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Kelas</h4>
        </div>
        <div class="card-body">
            <a class='btn btn-info  btn-gradient-info' href="{{ route('kelas.create') }}"><i
                    class='mdi mdi-plus menu-icon'></i>
                Tambah Kelas</a>
            <br><br>
            <table class="display compact cell-border" id="table">
                <thead>
                    <tr>
                        <th style="text-align: center;" width="30px"> No </th>
                        <th style="text-align: center;"> Nama Kelas </th>
                        <th style="text-align: center;"> Tahun / Semester </th>
                        <th> Wali Kelas </th>
                        <th style="text-align: center;"> Aksi </th>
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
        $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('kelas.index') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: (data, type, row, meta) => {
                        return data.tingkat.nama_tingkat + '-' + data.nama_kelas
                    },
                    name: 'kelas.nama_kelas',
                    className: 'text-center'
                },
                {
                    data: (data, type, row, meta) => {
                        return data.kurikulum.tahun_ajaran + ' ' + data.kurikulum.semester
                    },
                    name: 'kurikulum.tahun_ajaran',
                    className: 'text-center'
                },
                {
                    data: 'guru.nama_guru',
                    name: 'guru.nama_guru'
                }
            ],
            columnDefs: [{
                targets: 4,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.id_kelas;
                    const aksi = siakad.tombolAksi({ ubah: siakad.isiUrl('{{ route('kelas.edit', '__id__') }}', id) });
                    const lain = `<a href="${siakad.isiUrl('{{ route('kelas.detail_kelas', '__id__') }}', id)}" class="btn btn-gradient-info btn-sm" title="Detail kelas"><i class="mdi mdi-information"></i></a> `;
                    return aksi + lain + siakad.tombolAksi({ hapus: siakad.isiUrl('{{ route('kelas.destroy', '__id__') }}', id) });
                }
            }]
        });
    });

</script>
<x-flash />
@endsection
