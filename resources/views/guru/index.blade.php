@extends('layout.master')
@section('title', 'Siakad | Guru')
@section('content')
<x-page-header judul="Guru" icon="icon-[lucide--contact-round]" :breadcrumb="['Data master', 'Guru']">
    <a class="btn btn-primary" href="{{ route('guru.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Guru
    </a>
</x-page-header>
<x-card judul="Data Guru">
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Nama</th>
                <th>Alamat</th>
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
                    const id = row.id_guru;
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
