@extends('layout.master')
@section('title', 'Siakad | Admin')
@section('content')
<x-page-header judul="Admin" icon="icon-[lucide--shield-user]" :breadcrumb="['Pengaturan', 'Admin']">
    <a class="btn btn-primary" href="{{ route('admin.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Admin
    </a>
</x-page-header>
@include('partials.gagal')
<x-card judul="Data Admin">
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Nama</th>
                <th>Email</th>
                <th class="w-28 text-center">Aksi</th>
            </tr>
        </thead>
    </table>
</x-card>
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
