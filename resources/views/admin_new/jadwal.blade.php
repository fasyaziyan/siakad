@extends('layout.master')
@section('title', 'Siakad | Jadwal Input Nilai')
@section('content')
<x-page-header judul="Jadwal Input Nilai" icon="mdi-account-card-details" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('jadwal.store') }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>Judul</label>
                    <input class="form-control" type="text" name="judul" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea class="form-control" name="keterangan"></textarea>
                </div>
                <div class="form-group">
                    <label>Tanggal</label>
                    <div class="input-group input-daterange d-flex align-items-center">
                        <input type="text" class="form-control timepicker" name="tanggal_mulai" autocomplete="off">
                        <div class="input-group-addon mx-2">Sampai</div>
                        <input type="text" class="form-control timepicker" name="tanggal_selesai" autocomplete="off">
                    </div>
                </div>
                <button type="submit" class="btn btn-gradient-primary mr-2">Simpan</button>
        </div>
        </form>
    </div>
</div>
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <table class="display compact cell-border" id="table">
                <thead>
                    <tr>
                        <th style="text-align: center;"> No </th>
                        <th style="text-align: center;"> Judul </th>
                        <th style="text-align: center;"> Keterangan </th>
                        <th style="text-align: center"> Tanggal Mulai </th>
                        <th style="text-align: center"> Tanggal Selesai </th>
                        <th style="text-align: center;"> Status </th>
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
            ajax: '{{ route('nilai.jadwal') }}',
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
                {
                    data: 'judul',
                    name: 'judul'
                },
                {
                    data: 'keterangan',
                    name: 'keterangan'
                },
                {
                    data: 'tanggal_mulai',
                    name: 'tanggal_mulai',
                    className: 'text-center'
                },
                {
                    data: 'tanggal_selesai',
                    name: 'tanggal_selesai',
                    className: 'text-center'
                },
                {
                    render: function (data, type, row) {
                        if (row.status == 'Active') {
                            return `<div class="dropdown">
                                        <button class="btn btn-success btn-sm dropdown-toggle" type="button" id="dropdownMenuButton1" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"> Active </button>
                                            <div class="dropdown-menu">
                                                <a href="#" class="dropdown-item update" data-id="${row.id}">Ubah Status</a>
                                            </div>
                                    </div>`;
                        }if (row.status == 'Inactive') {
                            return `<div class="dropdown">
                                        <button class="btn btn-warning btn-sm dropdown-toggle" @if($jadwal == true) Disabled @endif type="button" id="dropdownMenuButton1" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"> Inactive </button>
                                            <div class="dropdown-menu">
                                                <a href="#" class="dropdown-item update" data-id="${row.id}">Ubah Status</a>
                                            </div>
                                    </div>`;
                        }else {
                            return `<div class="dropdown">
                                        <button class="btn btn-danger btn-sm dropdown-toggle" type="button" id="dropdownMenuButton1" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"> Disabled </button>
                                             <div class="dropdown-menu">
                                                <a href="#" class="dropdown-item" data-hapus="${siakad.isiUrl('{{ route('jadwal.delete', '__id__') }}', row.id)}">Hapus</a>
                                            </div>
                                     </div>`;
                        }
                    },
                    className: 'text-center'
                },
            ]
        });
    });

</script>
<script type="module">
    $(document).on('click', '.update', function (event) {
        event.preventDefault();
        siakad.konfirmasiPost(siakad.isiUrl('{{ route('jadwal.update', '__id__') }}', $(this).attr('data-id')), {
            judul: 'Apakah Anda Yakin Ingin Mengubah Status?',
            teks: 'Data yang diubah tidak dapat dikembalikan!',
            tombol: 'Ya, Ubah!',
            berhasil: 'Data Berhasil Diubah',
            gagal: 'Status tidak bisa diubah',
            teksGagal: 'Status jadwal gagal diubah.',
        });
    });
</script>
<x-flash-sukses />
<script type="module">
    $(document).ready(function() {
        $('.timepicker').datetimepicker();
        });
</script>
@endsection