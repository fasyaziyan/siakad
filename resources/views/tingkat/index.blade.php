@extends('layout.master')
@section('title', 'Siakad | Tingkat')
@section('content')
<x-page-header judul="Tingkat" icon="mdi-account-card-details" :breadcrumb="['Tingkat', 'Home']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Tingkat</h4>
        </div>
        <div class="card-body">
            @if($tingkat)
            <a class='btn btn-info btn-gradient-info tingkat' href="#"><i class='mdi mdi-plus menu-icon'></i>
                Tambah Tingkat</a>
            @else
            <a class='btn btn-info btn-gradient-info create' href="{{ route('tingkat.create') }}"><i class='mdi mdi-plus menu-icon'></i>
                Tambah Tingkat</a>
            @endif
            <br><br>
            <table class="display compact cell-border" id="table">
                <thead>
                    <tr>
                        <th width="20px"> No </th>
                        <th> ID Tingkat </th>
                        <th> Nama Tingkat </th>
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
            ajax: '{{ route('tingkat.index') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: true,
                    className: 'text-center'
                },
                {
                    data: 'id_tingkat',
                    name: 'id_tingkat',
                    className: 'text-center'
                },
                {
                    name: 'nama_tingkat',
                    data: 'nama_tingkat',
                    className: 'text-center'
                }
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.id_tingkat;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('tingkat.edit', '__id__') }}', id),
                        hapus: siakad.isiUrl('{{ route('tingkat.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
    });

</script>
<script type="module">
    $(document).on('click', '.tingkat', function () {
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: 'Hanya dapat menambahkan data 3 tingkat!',
        })
    });
</script>
<x-flash />
@endsection
