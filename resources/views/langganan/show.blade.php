@extends('layout.master')
@section('title', 'Siakad | Langganan')
@section('content')
<x-page-header judul="Langganan" icon="icon-[lucide--receipt-text]" :breadcrumb="['Pengaturan', 'Langganan']"
    keterangan="Masa langganan siakad sekolah ini dan tagihannya." />

@include('layout._pesan')

<div class="grid gap-6 lg:grid-cols-2">
    <x-card judul="Status">
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-base-content/60">Status</dt>
            <dd><span class="badge {{ $langganan->warna() }} badge-soft">{{ $langganan->nama() }}</span></dd>
            @if ($sekolah->paket)
            <dt class="text-base-content/60">Paket</dt>
            <dd>{{ \App\Support\Paket::nama($sekolah->paket) }}</dd>
            @endif
            <dt class="text-base-content/60">Berlaku sampai</dt>
            <dd>{{ $langganan->sampai?->translatedFormat('j F Y') ?? 'Tanpa batas' }}</dd>
        </dl>
        @if ($langganan->sampai)
        <p class="mt-4 text-sm text-base-content/60">
            Setelah tanggal itu ada masa tenggang {{ \App\Support\Langganan::tenggangHari() }} hari. Kalau belum diperpanjang, siakad jadi baca saja: semua orang masih bisa login, melihat dan mencetak rapor, tapi tidak bisa mengubah data. Tidak ada data yang dihapus.
        </p>
        @endif
    </x-card>

    <x-card judul="Cara membayar">
        @if ($penagih['rekening'] || $penagih['kontak'])
        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            @if ($penagih['nama'])
            <dt class="text-base-content/60">Penerima</dt>
            <dd>{{ $penagih['nama'] }}</dd>
            @endif
            @if ($penagih['rekening'])
            <dt class="text-base-content/60">Pembayaran</dt>
            <dd class="whitespace-pre-line">{{ $penagih['rekening'] }}</dd>
            @endif
            @if ($penagih['kontak'])
            <dt class="text-base-content/60">Konfirmasi ke</dt>
            <dd>{{ $penagih['kontak'] }}</dd>
            @endif
        </dl>
        <p class="mt-4 text-sm text-base-content/60">Sebutkan nomor tagihan saat membayar. Langganan diperpanjang setelah pembayaran dikonfirmasi.</p>
        @else
        <p class="text-sm text-base-content/60">Hubungi pengelola siakad untuk informasi pembayaran.</p>
        @endif
    </x-card>
</div>

<x-card judul="Tagihan" class="mt-6" :padding="false">
    @if ($tagihan->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada tagihan.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Keterangan</th>
                    <th class="text-right">Jumlah</th>
                    <th>Jatuh tempo</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tagihan as $t)
                <tr>
                    <td class="font-mono text-sm">{{ $t->nomor }}</td>
                    <td class="text-sm">
                        {{ $t->keterangan }}
                        @if ($t->periode_mulai && $t->periode_sampai)
                        <div class="text-xs text-base-content/50">{{ $t->periode_mulai->format('d-m-Y') }} sampai {{ $t->periode_sampai->format('d-m-Y') }}</div>
                        @endif
                    </td>
                    <td class="text-right tabular-nums">{{ $t->rupiah() }}</td>
                    <td class="text-sm">{{ $t->jatuh_tempo?->format('d-m-Y') ?? '-' }}</td>
                    <td>
                        <span @class(['badge badge-soft badge-sm', 'badge-success' => $t->status === 'lunas', 'badge-error' => $t->terlambat(), 'badge-warning' => $t->status === 'belum' && ! $t->terlambat()])>{{ $t->namaStatus() }}</span>
                        @if ($t->dibayar_pada)
                        <div class="text-xs text-base-content/50">{{ $t->dibayar_pada->format('d-m-Y') }}</div>
                        @endif
                    </td>
                    <td class="text-right">
                        <a href="{{ route('langganan.cetak', $t->id) }}" target="_blank" class="btn btn-ghost btn-xs">
                            <span class="icon-[lucide--printer] size-4"></span> Cetak
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>
@endsection
