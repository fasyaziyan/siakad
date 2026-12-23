@extends('layout.master')
@section('title', 'Siakad | Penerimaan')
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header judul="Penerimaan" icon="icon-[lucide--receipt]" :breadcrumb="['Keuangan', 'Penerimaan']"
    keterangan="Semua pembayaran siswa di antara dua tanggal. Pembayaran yang dibatalkan tidak ikut dijumlah." />

@include('layout._pesan')

<form method="get" action="{{ route('keuangan.pembayaran') }}" class="mb-6 flex flex-wrap items-end gap-3">
    <x-input type="date" label="Dari" name="dari" :value="$dari" />
    <x-input type="date" label="Sampai" name="sampai" :value="$sampai" />
    <button class="btn btn-primary mb-1">Tampilkan</button>
    <button type="button" class="btn btn-ghost mb-1" onclick="window.print()"><span class="icon-[lucide--printer] size-4"></span> Cetak</button>
    <a href="{{ route('keuangan.pembayaran.excel', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn btn-ghost mb-1"><span class="icon-[lucide--file-spreadsheet] size-4"></span> Unduh Excel</a>
</form>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Jumlah diterima" :nilai="$rp($total)" icon="icon-[lucide--receipt]" warna="bg-success/10 text-success" />
    @foreach (\App\Models\PembayaranSiswa::CARA as $kunci => $nama)
    <x-stat :label="$nama" :nilai="$rp($perCara->get($kunci, 0))" icon="icon-[lucide--hand-coins]" />
    @endforeach
</div>

<x-card :padding="false">
    @if ($pembayaran->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Tidak ada pembayaran di tanggal itu.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kuitansi</th>
                    <th>Siswa</th>
                    <th>Cara</th>
                    <th>Dicatat oleh</th>
                    <th class="text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pembayaran as $p)
                <tr @class(['opacity-60' => $p->batal()])>
                    <td class="whitespace-nowrap">{{ $p->tanggal->format('d-m-Y') }}</td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('keuangan.kuitansi', $p) }}" target="_blank" class="link link-hover">{{ $p->nomor }}</a>
                        @if ($p->batal())<span class="badge badge-error badge-soft badge-sm">Dibatalkan</span>@endif
                    </td>
                    <td>
                        @if ($p->siswa)
                        <a href="{{ route('keuangan.siswa', $p->siswa) }}" class="link link-hover">{{ $p->siswa->nama }}</a>
                        <div class="text-xs text-base-content/50">{{ $p->siswa->kelas?->tingkat?->nama_tingkat }} - {{ $p->siswa->kelas?->nama_kelas }}</div>
                        @endif
                    </td>
                    <td class="text-sm">{{ $p->namaCara() }}</td>
                    <td class="text-sm">{{ $p->oleh }}</td>
                    <td class="text-right tabular-nums">{{ $p->rupiah() }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5">Jumlah</th>
                    <th class="text-right tabular-nums">{{ $rp($total) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</x-card>
@endsection
