@extends('layout.master')
@section('title', 'Siakad | Mapel')
@section('content')
<x-page-header judul="Penugasan Mengajar" icon="icon-[lucide--book-open]" :breadcrumb="['Guru & pelajaran', 'Penugasan Mengajar']"
    keterangan="Mapel yang diajarkan di tiap kelas dan gurunya. Pilihan mapel diambil dari katalog Mata Pelajaran.">
    <a class="btn btn-primary" href="{{ route('mapel.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Mapel
    </a>
</x-page-header>
<x-card judul="Atur per kelas" keterangan="Centang mapel kelas itu dan pilih gurunya dalam satu halaman." class="mb-6">
    @if ($kelas->isEmpty())
    <p class="text-sm text-base-content/60">Belum ada kelas aktif.</p>
    @else
    <div class="flex flex-wrap gap-2">
        @foreach ($kelas as $k)
        <a href="{{ route('mapel.kelas', $k) }}" class="btn btn-sm btn-outline">
            {{ $k->tingkat?->nama_tingkat }} {{ $k->nama_kelas }}
            <span class="badge badge-sm">{{ $k->mapel_count }}</span>
        </a>
        @endforeach
    </div>
    @endif
</x-card>
<x-card judul="Data Mapel">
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
        const tabel = $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('mapel.index') }}',
                data: (d) => { d.status = $('#filter_status').val() },
            },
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
                    className: 'font-medium',
                    render: (data, type, row) => type === 'display' ? siakad.namaDenganStatus(data, row) : data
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
        $('#filter_status').on('change', () => tabel.ajax.reload());
    });

</script>
<x-flash />
@endsection
