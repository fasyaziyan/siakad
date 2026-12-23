@extends('layout.master')
@section('title', 'Siakad | Jadwal Input Nilai')
@section('content')
<x-page-header judul="Jadwal Input Nilai" icon="icon-[lucide--calendar-clock]" :breadcrumb="['Nilai & rapor', 'Jadwal Input Nilai']" />
<div class="grid gap-6 2xl:grid-cols-3">
    <form action="{{ route('jadwal.store') }}" method="post">
        @csrf
        <x-card judul="Tambah jadwal">
            <div class="grid gap-x-6 md:grid-cols-2 2xl:grid-cols-1">
            <x-input label="Judul" name="judul" :value="old('judul')" penuh />
            <x-textarea label="Keterangan" name="keterangan" rows="2" :value="old('keterangan')" penuh />
            <x-field label="Tanggal mulai" name="tanggal_mulai">
                <label class="input w-full">
                    <span class="icon-[lucide--calendar] size-4 opacity-50"></span>
                    <input type="text" class="timepicker" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" autocomplete="off">
                </label>
            </x-field>
            <x-field label="Tanggal selesai" name="tanggal_selesai">
                <label class="input w-full">
                    <span class="icon-[lucide--calendar] size-4 opacity-50"></span>
                    <input type="text" class="timepicker" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" autocomplete="off">
                </label>
            </x-field>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </x-card>
    </form>
    <x-card judul="Daftar jadwal" class="2xl:col-span-2">
        <table class="table" id="table">
            <thead>
                <tr>
                    <th class="w-12 text-center">No</th>
                    <th>Judul</th>
                    <th>Keterangan</th>
                    <th class="text-center">Tanggal Mulai</th>
                    <th class="text-center">Tanggal Selesai</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
        </table>
    </x-card>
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
                    name: 'judul',
                    className: 'font-medium'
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
                    // Status jadwal dan tombol untuk mengubahnya. Jadwal yang
                    // tidak aktif tidak bisa diaktifkan selagi ada jadwal aktif.
                    render: function (data, type, row) {
                        if (row.status == 'Active') {
                            return `<div class="flex items-center justify-center gap-2">
                                        <span class="badge badge-success badge-soft">Aktif</span>
                                        <a href="#" class="btn btn-ghost btn-xs update" data-id="${row.id}">Ubah status</a>
                                    </div>`;
                        }
                        if (row.status == 'Inactive') {
                            return `<div class="flex items-center justify-center gap-2">
                                        <span class="badge badge-warning badge-soft">Belum aktif</span>
                                        <button type="button" class="btn btn-ghost btn-xs update" data-id="${row.id}" @if($jadwal->isNotEmpty()) disabled title="Masih ada jadwal yang aktif" @endif>Ubah status</button>
                                    </div>`;
                        }
                        return `<div class="flex items-center justify-center gap-2">
                                    <span class="badge badge-error badge-soft">Selesai</span>
                                    <a href="#" class="btn btn-ghost btn-xs text-error" data-hapus="${siakad.isiUrl('{{ route('jadwal.delete', '__id__') }}', row.id)}">Hapus</a>
                                </div>`;
                    },
                    orderable: false,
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