@extends('layout.master')
@section('title', 'Siakad | Tahun Ajaran')
@section('content')
<x-page-header judul="Tahun Ajaran" icon="icon-[lucide--layers]" :breadcrumb="['Pengaturan', 'Tahun Ajaran']"
    keterangan="Daftar tahun ajaran dan semester. Sebelumnya bernama Kurikulum.">
    <a class="btn btn-primary" href="{{ route('kurikulum.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Tahun Ajaran
    </a>
</x-page-header>
<x-card judul="Tahun Ajaran">
    <table class="table" id="table">
        <thead>
            <tr>
                <th class="w-12 text-center">No</th>
                <th>Tahun Ajaran</th>
                <th>Semester</th>
                <th class="w-28 text-center">Aksi</th>
            </tr>
        </thead>
    </table>
</x-card>
@endsection
@section('script')
<script type="module">
    $(document).ready(function() {
        $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('kurikulum.index') }}',
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, orderable: false, className: 'text-center' },
                { data: 'tahun_ajaran', name: 'tahun_ajaran', className: 'font-medium' },
                // Kolom semester berisi "Ganjil" atau "Genap" (dulu dibandingkan dengan 1, jadi selalu tampil Genap).
                { data: 'semester', name: 'semester', render: (data) => data === 'Ganjil'
                    ? '<span class="badge badge-soft badge-primary">Semester Ganjil</span>'
                    : '<span class="badge badge-soft badge-secondary">Semester Genap</span>' },
                { data: 'action', name: 'action', searchable: false, orderable: false, className: 'text-center' }
            ],
            columnDefs: [{
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    const id = row.id_kuri;
                    return siakad.tombolAksi({
                        ubah: siakad.isiUrl('{{ route('kurikulum.edit', '__id__') }}', id),
                        hapus: siakad.isiUrl('{{ route('kurikulum.destroy', '__id__') }}', id),
                    });
                }
            }]
        });
    });
    </script>
<x-flash />
@endsection
