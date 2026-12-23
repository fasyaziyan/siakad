@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Siswa" icon="icon-[lucide--users-round]" :breadcrumb="['Siswa & kelas', 'Siswa']">
    <a class="btn btn-outline border-base-300" href="{{ route('impor.index') }}">
        <span class="icon-[lucide--file-spreadsheet] size-4"></span> Impor Excel
    </a>
    <a class="btn btn-primary" href="{{ route('siswa.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Siswa
    </a>
</x-page-header>
@include('partials.gagal')
<x-card judul="Data Siswa" :keterangan="$kurang ? 'Sebagian data siswa aktif belum lengkap. Pilih di Data untuk melihat siapa saja.' : null">
    <x-slot:aksi>
        @if ($kurang)
        <label class="flex items-center gap-2 text-sm text-base-content/70" for="filter_kurang">Data</label>
        <select class="select select-sm w-56" id="filter_kurang">
            <option value="">Semua</option>
            @foreach ($kurang as $kunci => $baris)
            <option value="{{ $kunci }}">{{ $baris['label'] }} ({{ $baris['jumlah'] }})</option>
            @endforeach
        </select>
        @endif
        <label class="flex items-center gap-2 text-sm text-base-content/70" for="filter_status">Tampilkan</label>
        <select class="select select-sm w-36" id="filter_status">
            <option value="aktif">Siswa aktif</option>
            <option value="lulus">Lulus</option>
            <option value="keluar">Keluar</option>
            <option value="semua">Semua</option>
        </select>
    </x-slot:aksi>
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Nama</th>
                <th>Jenis Kelamin</th>
                <th class="text-center">Kelas</th>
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
                url: '{{ route('siswa.index') }}',
                data: (d) => { d.status = $('#filter_status').val(); d.kurang = $('#filter_kurang').val() || '' },
            },
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: 'nama',
                    name: 'nama'
                },
                {
                    data: 'jenis_kelamin',
                    name: 'jenis_kelamin'
                },
                {
                    data: (data, type, row, meta) => {
                        const kelas = data.kelas.tingkat.nama_tingkat + '-' + data.kelas.nama_kelas
                        // Siswa lulus atau keluar: kelas terakhirnya.
                        return data.status && data.status !== 'aktif'
                            ? `<span class="badge badge-soft ${data.status === 'lulus' ? 'badge-success' : 'badge-neutral'}">${data.status === 'lulus' ? 'Lulus' : 'Keluar'} (${kelas})</span>`
                            : kelas
                    },
                    name: 'kelas.tingkat.nama_tingkat',
                    className: 'text-center'
                }
            ],
            columnDefs: [{
                targets: 4,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.id_siswa;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('siswa.edit', '__id__') }}', id),
                        lain: [{ url: siakad.isiUrl('{{ route('siswa.status', '__id__') }}', id), judul: 'Lulus/Keluar', ikon: 'icon-[lucide--graduation-cap]' }],
                        hapus: siakad.isiUrl('{{ route('siswa.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
        $('#filter_status, #filter_kurang').on('change', () => tabel.ajax.reload());
    });

</script>
<x-flash />
@endsection
