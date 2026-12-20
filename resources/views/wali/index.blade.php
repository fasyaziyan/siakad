@extends('layout.master')
@section('title', 'Siakad | Nilai & Raport')
@section('content')
<x-page-header judul="Rapot Siswa per Kelas" icon="icon-[lucide--clipboard-list]" :breadcrumb="['Wali kelas', 'Rapot Siswa']" />
<x-card judul="Daftar siswa" keterangan="Pilih kelas yang Anda walikan.">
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
        Pilih kelas untuk melihat siswanya.
    </div>
    <div class="tampung hidden">
        <table class="table" id="table">
            <thead>
                <tr>
                    <th class="w-12 text-center">No</th>
                    <th class="w-40">NISN</th>
                    <th>Nama Siswa</th>
                    <th class="w-28 text-center">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</x-card>
@if ($kelas->isNotEmpty())
<x-card judul="Rapor satu kelas" keterangan="Periksa kelengkapan rapor tiap siswa, cetak semua rapor kelas dalam satu PDF, atau unduh leger nilai." class="mt-6">
    <div class="flex flex-wrap gap-2">
        @foreach ($kelas as $data)
        <a href="{{ route('rapor_kelas.show', $data->id_kelas) }}" class="btn btn-outline border-base-300">
            <span class="icon-[lucide--list-checks] size-4"></span> {{ $data->tingkat->nama_tingkat }} - {{ $data->nama_kelas }}
        </a>
        @endforeach
    </div>
</x-card>
@endif
@if ($lulus_keluar->isNotEmpty())
<x-card judul="Siswa lulus atau keluar" keterangan="Siswa yang Anda walikan di semester terakhirnya. Rapotnya tetap bisa dibuka dan dicetak." class="mt-6">
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <th>Nama</th>
                    <th>Status</th>
                    <th>Kelas terakhir</th>
                    <th class="w-20 text-center">Rapot</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lulus_keluar as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="font-medium">{{ $item->siswa->nama }}</td>
                    <td>{{ $item->siswa->namaStatus() }} {{ $item->siswa->tanggal_keluar?->format('d-m-Y') }}</td>
                    <td>{{ $item->terakhir ? $item->terakhir->namaTingkat().' - '.$item->terakhir->namaKelas().', '.$item->terakhir->tahunAjaran().' '.$item->terakhir->namaSemester() : '-' }}</td>
                    <td class="text-center">
                        <a href="{{ route('wali.detail_rapot', $item->siswa->id_siswa) }}" class="btn btn-ghost btn-sm btn-square" title="Lihat rapot" aria-label="Lihat rapot">
                            <span class="icon-[lucide--eye] size-4"></span>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
@endif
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
                ajax: '{{ route('wali.index_kelas',':id_kelas') }}'.replace(':id_kelas', id_kelas),
                processing: true,
                serverSide: true,
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: true,
                        className: 'text-center',
                    },
                    {
                        data: 'nisn',
                        name: 'nisn',
                        orderable: false,
                        searchable: true,
                    },
                    {
                        data: 'nama',
                        name: 'nama',
                        orderable: false,
                        searchable: true,
                    }
                ],
                columnDefs: [{
                    targets: 3,
                    className: 'text-center',
                    orderable: false,
                    render: function (data, type, row) {
                        return siakad.tombolAksi({
                            lain: [
                                { url: siakad.isiUrl('{{ route('wali.profil_siswa', '__id__') }}', row.id_siswa), judul: 'Profil siswa', ikon: 'icon-[lucide--user-round]' },
                                { url: siakad.isiUrl('{{ route('wali.detail_rapot', '__id__') }}', row.id_siswa), judul: 'Lihat rapot', ikon: 'icon-[lucide--eye]' },
                            ],
                        });
                    }
                }]
            });
        });
    });

</script>
@endsection
