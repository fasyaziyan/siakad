@extends('layout.master')
@section('title', 'Siakad | Kurikulum')
@section('content')
<x-page-header judul="Kurikulum" icon="mdi-account-card-details" :breadcrumb="['Kurikulum', 'Home']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Kurikulum</h4>
        </div>
        <div class="card-body">
            <a class='btn btn-info  btn-gradient-info' href="{{ route('kurikulum.create') }}"><i
                    class='mdi mdi-plus menu-icon'></i>
                Tambah Kurikulum</a>
            <br><br>
            <table class="display compact cell-border" id="table">
                <thead>
                    <tr>
                        <th width="20px"> No </th>
                        <th> Tahun Ajaran </th>
                        <th style="text-align: center"> Semester </th>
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
    $(document).ready(function() {
        $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('kurikulum.index') }}',
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, orderable: false, className: 'text-center' },
                { data: 'tahun_ajaran', name: 'tahun_ajaran', className: 'text-center'},
                { data: 'semester', name: 'semester', className: 'text-center', render: function(data, type, row) {
                    if (data == 1) {
                        return 'Semseter Ganjil ';
                    } else {
                        return 'Semester Genap';
                    }
                } },
                { data: 'action', name: 'action', searchable: false, orderable: false, className: 'text-center' }
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.id_kuri;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('kurikulum.edit', '__id__') }}', id),
                        hapus: siakad.isiUrl('{{ route('kurikulum.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
    });
    </script>
<x-flash />
@endsection
