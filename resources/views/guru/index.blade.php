@extends('layout.master')
@section('title', 'Siakad | Guru')
@section('content')
<x-page-header judul="Guru" icon="icon-[lucide--contact-round]" :breadcrumb="['Guru & pelajaran', 'Guru']">
    <a class="btn btn-outline border-base-300" href="{{ route('impor.index') }}">
        <span class="icon-[lucide--file-spreadsheet] size-4"></span> Impor Excel
    </a>
    <a class="btn btn-primary" href="{{ route('guru.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Guru
    </a>
</x-page-header>
@include('partials.gagal')
<x-card judul="Data Guru" :keterangan="$kurang ? 'Sebagian data guru aktif belum lengkap. Pilih di Data untuk melihat siapa saja.' : null">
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
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
            <option value="semua">Semua</option>
        </select>
    </x-slot:aksi>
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
        const tabel = $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('guru.index') }}',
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
                    data: 'nama_guru',
                    name: 'nama_guru',
                    render: (data, type, row) => type === 'display' ? siakad.namaDenganStatus(data, row) : data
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
        $('#filter_status, #filter_kurang').on('change', () => tabel.ajax.reload());
    });

</script>
<x-flash />
@endsection
