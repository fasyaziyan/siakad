@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Daftar Mata Pelajaran" icon="mdi-account-card-details" />
@if( $jadwal->count() == 0 )
<div class="alert alert-danger" role="alert">
    <i class="mdi mdi-alert-circle"></i> Jadwal Input Nilai Belum Ditentukan Oleh Admin
  </div>
@endif
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <table class="display cell-border comapct" id="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th style="text-align: center">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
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
                    width: '20px',
                },
                {
                    data: 'nama_mapel',
                    name: 'nama_mapel'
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
                    @if( $jadwal->count() == !0 )
                    <a href="{{ route('nilai.show', ':id_mapel') }}"
                        class='btn btn-outline-info btn-icon-text btn-sm'> Input Nilai <i class="mdi mdi-information btn-icon-append"></i> </a>
                    @else
                    <button type="button" class="btn btn-secondary" disabled>Input Nilai</button>
                    @endif
                    `.replace(':id_mapel', row.id_mapel);
                }
            }]
        });
    });

</script>
<x-flash-sukses gaya="popup" />
@endsection
