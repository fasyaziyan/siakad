@extends('layout.master')
@section('title', 'Siakad | Tabungan Siswa')
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header judul="Tabungan Siswa" icon="icon-[lucide--piggy-bank]" :breadcrumb="['Keuangan', 'Tabungan']"
    keterangan="Saldo tabungan siswa aktif per kelas. Buka kelas untuk mencatat setoran atau penarikan." />

@include('layout._pesan')

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat label="Saldo semua siswa" :nilai="$rp($totalSaldo)" icon="icon-[lucide--piggy-bank]" />
    <x-stat label="Setoran bulan ini" :nilai="$rp($setorBulanIni)" icon="icon-[lucide--arrow-down-to-line]" warna="bg-success/10 text-success" />
    <x-stat label="Penarikan bulan ini" :nilai="$rp($tarikBulanIni)" icon="icon-[lucide--arrow-up-from-line]" warna="bg-warning/15 text-warning" />
</div>

<x-card judul="Per kelas" :padding="false" class="max-w-4xl">
    @if ($kelas->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada kelas aktif.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th class="text-right">Siswa</th>
                    <th class="text-right">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kelas as $k)
                <tr>
                    <td><a href="{{ route('tabungan.kelas', $k) }}" class="link link-hover font-medium">{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}</a></td>
                    <td class="text-right tabular-nums">{{ $k->siswa_count }}</td>
                    <td class="text-right font-medium tabular-nums">{{ $rp($saldo->get($k->id_kelas, 0)) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>

@include('keuangan._bendahara')
@endsection
