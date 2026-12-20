@extends('pengelola.layout')
@section('title', 'Tagihan')
@section('content')
<x-page-header judul="Tagihan" icon="icon-[lucide--receipt-text]" :breadcrumb="['Pengelola', 'Tagihan']"
    keterangan="Tagihan langganan semua sekolah. Tagihan baru dibuat dari halaman sekolah." />

@include('pengelola._pesan')

<div class="mb-6 grid gap-4 sm:grid-cols-2">
    <x-stat label="Belum dibayar" :nilai="'Rp '.number_format($belum, 0, ',', '.')" icon="icon-[lucide--hourglass]" warna="bg-warning/10 text-warning" />
    <x-stat label="Lunas tahun ini" :nilai="'Rp '.number_format($lunasTahunIni, 0, ',', '.')" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
</div>

<div class="mb-4 flex flex-wrap gap-2">
    <a href="{{ route('pengelola.tagihan') }}" @class(['btn btn-sm', 'btn-active' => $status === null])>Semua</a>
    @foreach (\App\Models\Tagihan::STATUS as $kunci => $nama)
    <a href="{{ route('pengelola.tagihan', ['status' => $kunci]) }}" @class(['btn btn-sm', 'btn-active' => $status === $kunci])>{{ $nama }}</a>
    @endforeach
</div>

<x-card :padding="false">
    @if ($tagihan->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada tagihan.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Sekolah</th>
                    <th>Keterangan</th>
                    <th class="text-right">Jumlah</th>
                    <th>Jatuh tempo</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tagihan as $t)
                @include('pengelola._tagihan_baris', ['t' => $t, 'denganSekolah' => true])
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4">{{ $tagihan->links() }}</div>
    @endif
</x-card>
@endsection
