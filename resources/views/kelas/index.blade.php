@extends('layout.master')
@section('title', 'Siakad | Kelas')
@section('content')
<x-page-header judul="Kelas" icon="icon-[lucide--school]" :breadcrumb="['Siswa & kelas', 'Kelas']">
    <a class="btn btn-primary" href="{{ route('kelas.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Kelas
    </a>
</x-page-header>
@include('partials.gagal')
<x-card judul="Data Kelas">
    <x-slot:aksi>
        <label class="flex items-center gap-2 text-sm text-base-content/70" for="filter_status">Tampilkan</label>
        <select class="select select-sm w-36" id="filter_status">
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
            <option value="semua">Semua</option>
        </select>
    </x-slot:aksi>
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Nama Kelas</th>
                <th>Tahun / Semester</th>
                <th>Wali Kelas</th>
                <th class="w-36 text-center">Aksi</th>
            </tr>
        </thead>
    </table>
</x-card>
@endsection
@section('script')
<script type="module">
    $(document).ready(function () {
        const tabel = $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('kelas.index') }}',
                data: (d) => { d.status = $('#filter_status').val() },
            },
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: (data, type, row, meta) => {
                        return siakad.namaDenganStatus(data.tingkat.nama_tingkat + '-' + data.nama_kelas, data)
                    },
                    name: 'kelas.nama_kelas',
                    className: 'font-medium'
                },
                {
                    data: (data, type, row, meta) => {
                        return data.kurikulum.tahun_ajaran + ' ' + data.kurikulum.semester
                    },
                    name: 'kurikulum.tahun_ajaran'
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
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('kelas.edit', '__id__') }}', id),
                        lain: [
                            { url: siakad.isiUrl('{{ route('kelas.detail_kelas', '__id__') }}', id), judul: 'Detail kelas', ikon: 'icon-[lucide--info]' },
                            { url: siakad.isiUrl('{{ route('mapel.kelas', '__id__') }}', id), judul: 'Mapel dan guru', ikon: 'icon-[lucide--book-open]' },
                        ],
                        hapus: siakad.isiUrl('{{ route('kelas.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
        $('#filter_status').on('change', () => tabel.ajax.reload());
    });

</script>
<x-flash />
@endsection
