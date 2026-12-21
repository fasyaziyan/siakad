@extends('layout.master')
@section('title', 'Siakad | Dashboard')
@section('content')
<x-page-header judul="Dashboard" icon="icon-[lucide--layout-dashboard]" keterangan="Ringkasan rapor, kehadiran dan pengumuman kamu." />

<x-sambutan judul="Sistem Informasi Akademik E-Rapot">
    E-Rapot mengubah penilaian manual dari guru terhadap peserta didik menjadi penilaian digital.
</x-sambutan>

@if ($presensi)
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-stat label="Hadir" :nilai="$presensi['hadir']" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
    <x-stat label="Sakit" :nilai="$presensi['sakit']" icon="icon-[lucide--thermometer]" warna="bg-info/10 text-info" />
    <x-stat label="Izin" :nilai="$presensi['izin']" icon="icon-[lucide--mail]" warna="bg-warning/10 text-warning" />
    <x-stat label="Alpa" :nilai="$presensi['alpa']" icon="icon-[lucide--circle-x]" warna="bg-error/10 text-error" />
</div>
<p class="-mt-3 mb-6 text-sm text-base-content/60">Kehadiran semester ini. <a href="{{ route('presensi.siswa') }}" class="link">Lihat hari tidak hadir</a></p>
@endif

@if ($pengumuman !== null)
<div class="mb-6 grid gap-5 xl:grid-cols-3">
    <x-card judul="Pengumuman" :padding="false" class="xl:col-span-2">
        <x-slot:aksi><a href="{{ route('pengumuman.papan') }}" class="btn btn-ghost btn-sm">Semua</a></x-slot:aksi>
        @include('pengumuman._daftar')
    </x-card>
    <x-card judul="Agenda" :padding="false">
        @include('pengumuman._agenda')
    </x-card>
</div>
@endif

<x-card judul="Rapor terakhir">
    @if ($raporTerakhir)
    <div class="flex flex-wrap items-center gap-4">
        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-primary/10 text-primary">
            <span class="icon-[lucide--book-open-check] size-6"></span>
        </span>
        <div class="flex-1">
            <div class="font-medium">{{ $raporTerakhir->tahunAjaran() }} {{ $raporTerakhir->namaSemester() }}</div>
            <div class="text-sm text-base-content/60">Sudah diterbitkan sekolah.</div>
        </div>
        <a href="{{ route('siswa.rapot_detail', $raporTerakhir->id_kuri) }}" class="btn btn-primary btn-sm"><span class="icon-[lucide--eye] size-4"></span> Lihat</a>
        <a href="{{ route('siswa.index_rapot') }}" class="btn btn-ghost btn-sm">Semua rapor</a>
    </div>
    @else
    <p class="text-base-content/60">Belum ada rapor yang diterbitkan. Nilai semester ini muncul setelah sekolah membagikan rapor.</p>
    @endif
</x-card>
@endsection
