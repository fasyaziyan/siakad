@extends('layout.master')
@section('title', 'Siakad | Kokurikuler')
@section('content')
<x-page-header judul="Kokurikuler" icon="icon-[lucide--sprout]" :breadcrumb="['Nilai & Rapot', 'Kokurikuler']"
    keterangan="Kegiatan kokurikuler tiap semester, kelas pesertanya dan dimensi yang dinilai. Deskripsi capaian tiap siswa tampil di rapor.">
    <a class="btn btn-primary" href="{{ route('kokurikuler.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Kegiatan
    </a>
</x-page-header>

@if (session('gagal'))
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>{{ session('gagal') }}</span>
</div>
@endif

<x-card judul="Daftar kegiatan" :padding="false">
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Semester</th>
                    <th>Kelas</th>
                    <th>Koordinator</th>
                    <th class="text-center">Dinilai</th>
                    <th class="w-40 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kegiatan as $k)
                <tr>
                    <td class="font-medium">
                        {{ $k->nama }}
                        @if ($k->tema)
                        <div class="text-sm font-normal text-base-content/60">{{ $k->tema }}</div>
                        @endif
                    </td>
                    <td>{{ $k->kurikulum?->tahun_ajaran }} {{ $k->kurikulum?->semester }}</td>
                    <td class="text-sm">{{ $k->kelas->map(fn ($kelas) => $kelas->tingkat?->nama_tingkat.'-'.$kelas->nama_kelas)->implode(', ') }}</td>
                    <td>{{ $k->koordinator?->nama_guru ?? '-' }}</td>
                    <td class="text-center">{{ $k->nilai_count }} siswa</td>
                    <td>
                        <div class="flex justify-center gap-1">
                            <a href="{{ route('kokurikuler.nilai', $k) }}" class="btn btn-ghost btn-sm" aria-label="Nilai {{ $k->nama }}"><span class="icon-[lucide--clipboard-check] size-4"></span> Nilai</a>
                            <a href="{{ route('kokurikuler.edit', $k) }}" class="btn btn-ghost btn-sm btn-square" title="Ubah" aria-label="Ubah {{ $k->nama }}"><span class="icon-[lucide--pencil] size-4"></span></a>
                            <a href="#" class="btn btn-ghost btn-sm btn-square text-error" title="Hapus" aria-label="Hapus {{ $k->nama }}" data-hapus="{{ route('kokurikuler.destroy', $k) }}"><span class="icon-[lucide--trash-2] size-4"></span></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-base-content/60">Belum ada kegiatan kokurikuler.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
@section('script')
<x-flash />
@endsection
