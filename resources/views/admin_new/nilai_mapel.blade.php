@extends('layout.master')
@section('title', 'Siakad | Nilai & Raport')
@section('content')
<x-page-header judul="Nilai Siswa per Mata Pelajaran" icon="icon-[lucide--clipboard-check]" :breadcrumb="['Nilai & Rapot', 'Nilai per Mapel']" />
<x-card judul="Mata pelajaran" keterangan="Pilih kelas untuk melihat mapel dan nilainya.">
    <x-slot:aksi>
        <select class="select select-sm w-44" id="id_kelas" aria-label="Pilih kelas">
            <option disabled selected>Pilih Kelas</option>
            @foreach ($kelas as $data)
            <option value="{{ $data->id_kelas }}">{{ $data->tingkat->nama_tingkat }} - {{ $data->nama_kelas }}</option>
            @endforeach
        </select>
    </x-slot:aksi>
    <div id="petunjuk" class="py-10 text-center text-base-content/50">
        <span class="icon-[lucide--school] mx-auto mb-2 block size-8"></span>
        Pilih kelas untuk melihat mata pelajarannya.
    </div>
    <div class="tampung hidden">
        <table class="table" id="table">
            <thead>
                <tr>
                    <th class="w-12 text-center">No</th>
                    <th>Nama Mapel</th>
                    <th>Nama Guru Pengajar</th>
                    <th class="w-32 text-center">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</x-card>
@endsection
@section('script')
<script type="module">
    $(document).ready(function () {
        $('#id_kelas').on('change', function () {
            $('#petunjuk').addClass('hidden');
            $('.tampung').removeClass('hidden');
            const id_kelas = $(this).val();
            $('#table').DataTable().destroy();
            $('#table').DataTable({
                ajax: '{{ route('nilai.showmapel',':id_kelas') }}'.replace(':id_kelas', id_kelas),
                processing: true,
                serverSide: true,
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
                        orderable: false,
                        searchable: true,
                        className: 'font-medium',
                    },
                    {
                        data: (data, type, row, meta) => {
                            return data.guru.nama_guru
                        },
                        name: 'guru.nama_guru',
                    }
                ],
                columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    return `<a href="{{ route('nilai.showmapel_detail', ':id_mapel') }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--eye] size-4"></span>Detail</a>`
                        .replace(':id_mapel', encodeURIComponent(row.id_mapel));
                }
            }]
            });
        });
    });

</script>
@endsection
