@extends('layout.master')
@section('title', 'Siakad | '.$siswa->nama)
@section('content')
<x-page-header :judul="$siswa->nama" icon="icon-[lucide--graduation-cap]" :breadcrumb="['Anak', $siswa->nama]"
    :keterangan="$siswa->isAktif()
        ? 'Kelas '.$siswa->kelas?->tingkat?->nama_tingkat.' - '.$siswa->kelas?->nama_kelas.' · NISN '.$siswa->nisn
        : $siswa->namaStatus().' · NISN '.$siswa->nisn">
    <a href="{{ route('ortu.index') }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kembali</a>
</x-page-header>

@if ($aksesSampai)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--info] size-5"></span>
    <span>{{ $siswa->nama }} sudah {{ strtolower($siswa->namaStatus()) }}. Rapor yang sudah terbit masih bisa dibuka dan dicetak sampai {{ $aksesSampai->translatedFormat('j F Y') }}. Simpan cetakannya sebelum tanggal itu.</span>
</div>
@endif

@if ($jumlah)
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-stat label="Hadir" :nilai="$jumlah['hadir']" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
    <x-stat label="Sakit" :nilai="$jumlah['sakit']" icon="icon-[lucide--thermometer]" warna="bg-info/10 text-info" />
    <x-stat label="Izin" :nilai="$jumlah['izin']" icon="icon-[lucide--mail]" warna="bg-warning/10 text-warning" />
    <x-stat label="Alpa" :nilai="$jumlah['alpa']" icon="icon-[lucide--circle-x]" warna="bg-error/10 text-error" />
</div>
@endif

<div class="grid gap-6 xl:grid-cols-2">
    <x-card judul="Rapor" keterangan="Rapor yang sudah diterbitkan sekolah." :padding="false">
        @if ($semester->isEmpty())
        <p class="px-6 py-8 text-center text-base-content/60">Belum ada rapor yang diterbitkan.</p>
        @else
        <ul class="divide-y divide-base-300">
            @foreach ($semester as $r)
            <li class="flex flex-wrap items-center gap-3 px-6 py-3">
                <span class="flex-1 font-medium">{{ $r->tahunAjaran() }} {{ $r->namaSemester() }}</span>
                <a href="{{ route('ortu.rapor', [$siswa, $r->id_kuri]) }}" class="btn btn-primary btn-sm"><span class="icon-[lucide--eye] size-4"></span> Lihat</a>
                <a href="{{ route('ortu.cetak', [$siswa, $r->id_kuri]) }}" class="btn btn-outline border-base-300 btn-sm"><span class="icon-[lucide--printer] size-4"></span> Cetak</a>
            </li>
            @endforeach
        </ul>
        @endif
    </x-card>

    @if ($jumlah)
    <x-card judul="Hari tidak hadir semester ini" :padding="false">
        @if ($tidakHadir->isEmpty())
        <p class="px-6 py-8 text-center text-base-content/60">Belum ada hari tidak hadir.</p>
        @else
        <ul class="divide-y divide-base-300">
            @foreach ($tidakHadir as $p)
            <li class="flex flex-wrap items-center gap-3 px-6 py-3">
                <span class="w-40 tabular-nums">{{ \App\Models\PenerbitanRapor::tanggalIndonesia($p->tanggal) }}</span>
                <span @class(['badge badge-soft', 'badge-info' => $p->status === 'S', 'badge-warning' => $p->status === 'I', 'badge-error' => $p->status === 'A'])>{{ $p->namaStatus() }}</span>
                <span class="text-sm text-base-content/60">{{ $p->keterangan }}</span>
            </li>
            @endforeach
        </ul>
        @endif
    </x-card>
    @endif

    @if ($keuangan)
    @include('keuangan._keluarga', $keuangan)
    @endif

    @if ($tabungan)
    @include('tabungan._keluarga', $tabungan)
    @endif
</div>
@endsection
