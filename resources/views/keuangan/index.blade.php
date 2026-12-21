@extends('layout.master')
@section('title', 'Siakad | Keuangan Siswa')
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header judul="Keuangan Siswa" icon="icon-[lucide--wallet]" :breadcrumb="['Keuangan', 'Tunggakan & Siswa']"
    keterangan="Sisa tagihan siswa per kelas. Buka kelas atau cari siswa untuk mencatat pembayaran.">
    <a href="{{ route('keuangan.terbitkan') }}" class="btn btn-primary">
        <span class="icon-[lucide--file-plus-2] size-4"></span> Terbitkan tagihan
    </a>
</x-page-header>

@include('layout._pesan')

@unless ($adaJenis)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--info] size-5"></span>
    <span>Mulai dengan membuat jenis tagihan, misalnya SPP bulanan, di <a href="{{ route('keuangan.jenis.index') }}" class="link">Jenis Tagihan</a>. Setelah itu terbitkan tagihannya untuk kelas atau siswa.</span>
</div>
@endunless

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Sisa tagihan" :nilai="$rp($total->sisa)" icon="icon-[lucide--wallet]" />
    <x-stat label="Lewat jatuh tempo" :nilai="$rp($total->lewat)" icon="icon-[lucide--clock-alert]" warna="bg-warning/15 text-warning" />
    <x-stat label="Siswa dengan sisa tagihan" :nilai="$total->menunggak" icon="icon-[lucide--users-round]" warna="bg-secondary/10 text-secondary" />
    <x-stat label="Diterima bulan ini" :nilai="$rp($total->bulanIni)" icon="icon-[lucide--receipt]" warna="bg-success/10 text-success" />
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <x-card judul="Per kelas" :padding="false" class="xl:col-span-2">
        @if ($kelas->isEmpty())
        <p class="px-6 py-10 text-center text-base-content/60">Belum ada kelas aktif.</p>
        @else
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th class="text-right">Ditagih</th>
                        <th class="text-right">Dibayar</th>
                        <th class="text-right">Sisa</th>
                        <th class="text-right">Lewat tempo</th>
                        <th class="text-right">Siswa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kelas as $k)
                    @php($r = $rekap->get($k->id_kelas))
                    <tr>
                        <td><a href="{{ route('keuangan.kelas', $k) }}" class="link link-hover font-medium">{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}</a></td>
                        <td class="text-right tabular-nums">{{ $rp($r->ditagih ?? 0) }}</td>
                        <td class="text-right tabular-nums">{{ $rp($r->dibayar ?? 0) }}</td>
                        <td class="text-right font-medium tabular-nums">{{ $rp($r->sisa ?? 0) }}</td>
                        <td @class(['text-right tabular-nums', 'text-warning' => ($r->lewat ?? 0) > 0])>{{ $rp($r->lewat ?? 0) }}</td>
                        <td class="text-right text-sm whitespace-nowrap">{{ (int) ($r->menunggak ?? 0) }} dari {{ $k->siswa_count }}</td>
                    </tr>
                    @endforeach
                    @if ($alumni->sisa > 0)
                    <tr>
                        <td class="text-base-content/70">Siswa lulus atau keluar</td>
                        <td class="text-right tabular-nums">{{ $rp($alumni->ditagih) }}</td>
                        <td class="text-right tabular-nums">{{ $rp($alumni->dibayar) }}</td>
                        <td class="text-right font-medium tabular-nums">{{ $rp($alumni->sisa) }}</td>
                        <td class="text-right tabular-nums">{{ $rp($alumni->lewat) }}</td>
                        <td class="text-right text-sm">{{ (int) $alumni->menunggak }}</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @endif
    </x-card>

    <x-card judul="Cari siswa" keterangan="Nama, NISN atau NIS, termasuk siswa yang sudah lulus atau keluar.">
        <form method="get" action="{{ route('keuangan.index') }}" class="join w-full">
            <input type="search" name="cari" value="{{ $cari }}" class="input join-item w-full" placeholder="Nama atau NISN" aria-label="Cari siswa">
            <button class="btn btn-primary join-item"><span class="icon-[lucide--search] size-4"></span></button>
        </form>
        @if ($hasilCari !== null)
        <ul class="mt-4 divide-y divide-base-300">
            @forelse ($hasilCari as $s)
            <li class="py-2">
                <a href="{{ route('keuangan.siswa', $s) }}" class="link link-hover font-medium">{{ $s->nama }}</a>
                <div class="text-xs text-base-content/60">
                    {{ $s->nisn }} · {{ $s->kelas?->tingkat?->nama_tingkat }} - {{ $s->kelas?->nama_kelas }}
                    @unless ($s->isAktif()) · {{ $s->namaStatus() }} @endunless
                </div>
            </li>
            @empty
            <li class="py-2 text-sm text-base-content/60">Tidak ada siswa dengan nama atau nomor itu.</li>
            @endforelse
        </ul>
        @endif
    </x-card>
</div>
@endsection
