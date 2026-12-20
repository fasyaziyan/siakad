@extends('layout.master')
@section('title', 'Siakad | Admin')
@section('content')
<x-page-header judul="Admin" icon="mdi-account-card-details" :breadcrumb="['Admin', 'Home']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Admin</h4>
        </div>
        <div class="card-body">
            <a class='btn btn-info  btn-gradient-info' href="{{ route('admin.create') }}"><i
                    class='mdi mdi-plus menu-icon'></i>
                Tambah Admin</a>
            <br><br>
            <table class="display cell-border comapct" id="table">
                <thead>
                    <tr>
                        <th style="text-align: center;" width="20px"> No </th>
                        <th> Nama </th>
                        <th> Email </th>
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
        $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('admin.index') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'email',
                    name: 'email'
                },
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.id;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('admin.edit', '__id__') }}', id),
                        hapus: siakad.isiUrl('{{ route('admin.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
    });

</script>
<x-flash />
@endsection
