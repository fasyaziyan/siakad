@extends('layout.master')
@section('title', 'Siakad | Kelas')
@section('content')
<x-page-header :judul="'Detail Kelas '.$kelas->tingkat->nama_tingkat.' - '.$kelas->nama_kelas" icon="icon-[lucide--school]" :breadcrumb="['Siswa & kelas', 'Kelas', 'Detail']">
    <a href="{{ route('kelas.index') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
    <a href="{{ route('kelas.absen', $kelas->id_kelas) }}" class="btn btn-primary">
        <span class="icon-[lucide--printer] size-4"></span> Cetak Absen
    </a>
</x-page-header>
<div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Nama Kelas" :nilai="$kelas->tingkat->nama_tingkat.' - '.$kelas->nama_kelas" icon="icon-[lucide--school]" warna="bg-violet-100 text-violet-700" />
    <x-stat label="Wali Kelas" :nilai="$kelas->guru->nama_guru" icon="icon-[lucide--contact-round]" warna="bg-sky-100 text-sky-700" />
    <x-stat label="Jumlah Siswa" :nilai="$siswa->count()" icon="icon-[lucide--users-round]" warna="bg-emerald-100 text-emerald-700" />
    <x-stat label="Laki-laki / Perempuan" :nilai="$siswa->where('jenis_kelamin', 'Laki-laki')->count().' / '.$siswa->where('jenis_kelamin', 'Perempuan')->count()" icon="icon-[lucide--venus-and-mars]" warna="bg-amber-100 text-amber-700" />
</div>
<x-card judul="Daftar Siswa" :padding="false">
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-12 text-center">No</th>
                    <th class="w-40">NISN</th>
                    <th>Nama Siswa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($siswa as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-base-content/60">{{ $item->nisn }}</td>
                    <td class="font-medium">{{ $item->nama }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="3" class="py-8 text-center text-base-content/50">Belum ada siswa di kelas ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
