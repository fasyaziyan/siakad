@extends('layout.master')
@section('title', 'Siakad | Rapot')
@section('content')
<x-page-header judul="Daftar Rapot" icon="icon-[lucide--book-open-check]" keterangan="Rapot setiap semester yang sudah diterbitkan sekolah. Rapot semester berjalan muncul setelah dibagikan." />
@if ($aksesSampai)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--info] size-5"></span>
    <span>Akun kamu sudah tidak aktif karena {{ strtolower(Auth::guard('siswa')->user()->namaStatus()) }}. Rapot yang sudah terbit masih bisa dibuka dan dicetak sampai {{ $aksesSampai->translatedFormat('j F Y') }}. Simpan cetakannya sebelum tanggal itu.</span>
</div>
@endif
<x-card>
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th class="text-center">Tahun Ajaran</th>
                <th class="text-center">Semester</th>
                <th class="w-52 text-center">Aksi</th>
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
            ajax: '{{ route('siswa.index_rapot') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                },
                {
                    data: 'kurikulum.tahun_ajaran',
                    name: 'kurikulum.tahun_ajaran',
                    className: 'text-center',
                },
                {
                    data: 'kurikulum.semester',
                    name: 'kurikulum.semester',
                    className: 'text-center',
                },
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    return `<div class="flex justify-center gap-2">
                    <a href="{{ route('siswa.rapot_detail', ':id_kuri') }}" class="btn btn-primary btn-sm"><span class="icon-[lucide--eye] size-4"></span>Detail</a>
                    <a href="{{ route('siswa.rapot_cetak', ':id_kuri') }}" class="btn btn-outline border-base-300 btn-sm"><span class="icon-[lucide--printer] size-4"></span>Cetak</a>
                    </div>`.replace(/:id_kuri/g, encodeURIComponent(row.id_kuri));
                }
            }]
        });
    });

</script>
<x-flash-sukses gaya="popup" />
@endsection
