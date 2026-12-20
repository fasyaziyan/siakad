@extends('layout.master')
@section('title', 'Siakad | Presensi')
@section('content')
<x-page-header judul="Presensi" icon="icon-[lucide--calendar-check-2]" :breadcrumb="['Presensi']"
    keterangan="Kehadiranmu di semester ini." />

@if ($jumlah === null)
<x-card><p class="py-6 text-center text-base-content/60">Belum ada semester berjalan.</p></x-card>
@else
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-stat label="Hadir" :nilai="$jumlah['hadir']" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
    <x-stat label="Sakit" :nilai="$jumlah['sakit']" icon="icon-[lucide--thermometer]" warna="bg-info/10 text-info" />
    <x-stat label="Izin" :nilai="$jumlah['izin']" icon="icon-[lucide--mail]" warna="bg-warning/10 text-warning" />
    <x-stat label="Alpa" :nilai="$jumlah['alpa']" icon="icon-[lucide--circle-x]" warna="bg-error/10 text-error" />
</div>

<x-card judul="Hari tidak hadir" :padding="false">
    @if ($tidakHadir->isEmpty())
    <p class="px-6 py-8 text-center text-base-content/60">Belum ada hari tidak hadir di semester ini.</p>
    @else
    <ul class="divide-y divide-base-300">
        @foreach ($tidakHadir as $p)
        <li class="flex flex-wrap items-center gap-3 px-6 py-3">
            <span class="w-44 tabular-nums">{{ \App\Models\PenerbitanRapor::tanggalIndonesia($p->tanggal) }}</span>
            <span @class(['badge badge-soft', 'badge-info' => $p->status === 'S', 'badge-warning' => $p->status === 'I', 'badge-error' => $p->status === 'A'])>{{ $p->namaStatus() }}</span>
            <span class="text-sm text-base-content/60">{{ $p->keterangan }}</span>
        </li>
        @endforeach
    </ul>
    @endif
</x-card>
@endif
@endsection
