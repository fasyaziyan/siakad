@extends('layout.master')
@section('title', 'Siakad | Raport')
@section('content')
<x-page-header judul="Rapot Siswa" icon="icon-[lucide--file-text]" :breadcrumb="['Nilai & Rapot', 'Rapot Siswa']" />
<div class="grid gap-6 xl:grid-cols-4">
    <x-card judul="Nilai KKM" keterangan="Batas nilai tuntas untuk semua mapel.">
        <div class="join w-full">
            <input type="text" class="input join-item w-full text-center text-lg font-semibold" id="kkm" name="set_kkm" value="{{ $kkm }}" inputmode="numeric" autocomplete="off" aria-label="Nilai KKM">
            <button type="button" class="btn btn-primary join-item simpan_kkm">Simpan</button>
        </div>
    </x-card>
    <x-card judul="Data Rapot Siswa" class="xl:col-span-3">
        <x-slot:aksi>
            <label class="text-sm text-base-content/70" for="filter_status">Tampilkan</label>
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
                    <th class="text-center">Kelas</th>
                    <th class="w-40 text-center">Aksi</th>
                </tr>
            </thead>
        </table>
    </x-card>
</div>
@endsection
@section('script')
<script type="module">
    $(document).ready(function () {
        const tabel = $('#table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route('nilai.show2') }}',
                data: (d) => { d.status = $('#filter_status').val() },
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
                    name: 'nama',
                    className: 'font-medium'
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
                targets: 3,
                className: 'text-center',
                orderable: false,
                render: function (data, type, row) {
                    return `<a href="{{ route('nilai.showadmin', ':id') }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--file-text] size-4"></span>Detail rapot</a>`
                        .replace(':id', encodeURIComponent(row.id_siswa));
                }
            }]
        });
        $('#filter_status').on('change', () => tabel.ajax.reload());
    });

</script>
<script type="module">
    $(document).ready(function() {
        $('.simpan_kkm').on('click', function() {
            var kkm = $('#kkm').val();
            if (kkm == '') {
                Swal.fire({
                    icon: 'error',
                    title: 'KKM belum diisi',
                    text: 'Kolom KKM tidak boleh kosong.',
                })
            } else {
                $.ajax({
                    url: "{{ route('nilai.setkkm') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        set_kkm: kkm
                    },
                    success: function(data) {
                        siakad.toast('KKM berhasil diubah');
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'KKM gagal disimpan',
                            text: (xhr.responseJSON && xhr.responseJSON.message) || 'Periksa lagi nilai KKM.',
                        })
                    }
                });
            }
        });
    });
    </script>
@endsection
