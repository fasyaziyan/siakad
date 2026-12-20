@extends('layout.master')
@section('title', 'Siakad | Guru')
@section('content')
<x-page-header judul="Guru" icon="mdi-account-card-details" :breadcrumb="['Guru', 'Home']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Data Guru</h4>
        </div>
        <div class="card-body">
            <a class='btn btn-info  btn-gradient-info' href="{{ route('guru.create') }}"><i
                    class='mdi mdi-plus menu-icon'></i>
                Tambah Guru</a>
            <br><br>
            <table class="display cell-border comapct" id="table">
                <thead>
                    <tr>
                        <th style="text-align: center;"> No </th>
                        <th> Nama </th>
                        <th> Alamat </th>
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
            ajax: '{{ route('guru.index') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: 'nama_guru',
                    name: 'nama_guru'
                },
                {
                    data: 'alamat',
                    name: 'alamat'
                },
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.nip;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('guru.edit', '__id__') }}', id),
                        hapus: siakad.isiUrl('{{ route('guru.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
    });

</script>
<x-flash />
@endsection
