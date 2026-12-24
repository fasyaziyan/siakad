@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Daftar Mata Pelajaran" icon="icon-[lucide--book-open]" keterangan="Mata pelajaran yang Anda ajar." />
@if( $jadwal->count() == 0 )
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>Jadwal input nilai belum ditentukan oleh admin.</span>
</div>
@endif
<x-card>
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Mata Pelajaran</th>
                <th class="text-center">Kelas</th>
                <th class="w-64 text-center">Aksi</th>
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
            ajax: '{{ route('raport.mapel') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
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
                    name: 'kelas.tingkat.nama_tingkat',
                    className: 'text-center'
                },
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    return `
                    @if( $jadwal->count() != 0 )
                    <a href="{{ route('nilai.show', ':id_mapel') }}" class="btn btn-primary btn-sm"><span class="icon-[lucide--pencil-line] size-4"></span>Input Nilai</a>
                    @else
                    <button type="button" class="btn btn-sm" disabled>Input Nilai</button>
                    @endif
                    @unless (\App\Support\SekolahAktif::get()?->madrasah())
                    <a href="{{ route('erapor.index', ':id_mapel') }}" class="btn btn-ghost btn-sm" title="Isi format nilai dari e-Rapor"><span class="icon-[lucide--file-spreadsheet] size-4"></span>e-Rapor</a>
                    @endunless
                    `.replaceAll(':id_mapel', encodeURIComponent(row.id_mapel));
                }
            }]
        });
    });

</script>
<x-flash-sukses gaya="popup" />
@endsection
