@extends('layout.master')
@section('title', 'Siakad | Mapel')
@section('content')
<x-page-header judul="Mapel" icon="mdi-account-card-details" :breadcrumb="['Mapel', 'Home']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Mapel</h4>
        </div>
        <div class="card-body">
            <a class='btn btn-info  btn-gradient-info' href="{{ route('mapel.create') }}"><i
                    class='mdi mdi-plus menu-icon'></i>
                Tambah Mapel</a>
            <br><br>
            <table class="display compact cell-border" id="table">
                <thead>
                    <tr>
                        <th width="20px"> No </th>
                        <th> Nama Mapel </th>
                        <th> Kelas </th>
                        <th> Nama Pengajar </th>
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
            ajax: '{{ route('mapel.index') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: true,
                    className: 'text-center'
                },
                {
                    data: 'nama_mapel',
                    name: 'nama_mapel'
                },
                {
                    data: (data, type, row, meta) => {
                        return data.kelas.tingkat.nama_tingkat + '-' + data.kelas.nama_kelas
                    },
                    name: 'kelas.tingkat.nama_tingkat',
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
                    const id = row.id_mapel;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('mapel.edit', '__id__') }}', id),
                        hapus: siakad.isiUrl('{{ route('mapel.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
    });

</script>
<x-flash />
@endsection
