@extends('layout.master')
@section('title', 'Siakad | Tingkat')
@section('content')
<x-page-header judul="Tingkat" icon="icon-[lucide--chart-no-axes-column]" :breadcrumb="['Data master', 'Tingkat']">
    @if($tingkat)
    <a class="btn btn-primary tingkat" href="#">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Tingkat
    </a>
    @else
    <a class="btn btn-primary create" href="{{ route('tingkat.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Tingkat
    </a>
    @endif
</x-page-header>
<x-card judul="Data Tingkat">
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>ID Tingkat</th>
                <th>Nama Tingkat</th>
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
                    className: 'text-base-content/60'
                },
                {
                    name: 'nama_tingkat',
                    data: 'nama_tingkat',
                    className: 'font-medium'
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
            title: 'Tingkat sudah lengkap',
            text: 'Hanya dapat menambahkan data 3 tingkat.',
        })
    });
</script>
<x-flash />
@endsection
