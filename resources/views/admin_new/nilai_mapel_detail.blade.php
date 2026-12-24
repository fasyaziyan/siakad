@extends('layout.master')
@section('title', 'Siakad | Detail Nilai')
@section('content')
<x-page-header judul="Detail Nilai Mata Pelajaran" icon="icon-[lucide--clipboard-check]" :breadcrumb="['Nilai & rapor', 'Nilai per Mapel', 'Detail']">
    @unless (\App\Support\SekolahAktif::get()?->madrasah())
    <a href="{{ route('erapor.index', $mapel) }}" class="btn btn-outline">
        <span class="icon-[lucide--file-spreadsheet] size-4"></span> Isi format e-Rapor
    </a>
    @endunless
    <a href="{{ route('nilai.mapel') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>
<div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Mata Pelajaran" :nilai="$mapel->nama_mapel" icon="icon-[lucide--book-open]" warna="bg-amber-100 text-amber-700" />
    <x-stat label="Guru Pengajar" :nilai="$mapel->guru->nama_guru" icon="icon-[lucide--contact-round]" warna="bg-sky-100 text-sky-700" />
    <x-stat label="Kelas" :nilai="$mapel->kelas->tingkat->nama_tingkat.'-'.$mapel->kelas->nama_kelas" icon="icon-[lucide--school]" warna="bg-violet-100 text-violet-700" />
    <x-stat label="Jumlah Siswa" :nilai="$siswa->count()" icon="icon-[lucide--users-round]" warna="bg-emerald-100 text-emerald-700" />
</div>
<x-card judul="Nilai siswa" :padding="false">
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-12 text-center">No</th>
                    <th class="w-40">NISN</th>
                    <th>Nama Siswa</th>
                    <th class="w-28 text-center">Nilai</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($nilai as $data)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-base-content/60">{{ $data->nisn }}</td>
                    <td class="font-medium">{{ $data->nama }}</td>
                    @if ($data->nilai == null)
                    <td class="text-center"><span class="badge badge-error badge-soft badge-sm">Kosong</span></td>
                    @else
                    <td class="text-center font-semibold tabular-nums">{{ $data->nilai }}</td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-8 text-center text-base-content/50">Belum ada siswa.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
