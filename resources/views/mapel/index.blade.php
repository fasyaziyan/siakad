@extends('layout.master')
@section('title', 'Siakad | Mapel')
@section('content')
<x-page-header judul="Mata Pelajaran" icon="icon-[lucide--book-open]" :breadcrumb="['Data master', 'Mata Pelajaran']">
    <a class="btn btn-primary" href="{{ route('mapel.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Mapel
    </a>
</x-page-header>
<x-card judul="Data Mapel">
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Nama Mapel</th>
                <th>Kelas</th>
                <th>Nama Pengajar</th>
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
                    name: 'nama_mapel',
                    className: 'font-medium'
                },
                {
                    data: (data, type, row, meta) => {
                        return data.kelas.tingkat.nama_tingkat + '-' + data.kelas.nama_kelas
                    },
                    name: 'kelas.tingkat.nama_tingkat'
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
