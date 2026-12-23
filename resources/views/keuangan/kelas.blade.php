@extends('layout.master')
@section('title', 'Siakad | Keuangan Kelas')
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header :judul="'Keuangan '.$kelas->tingkat?->nama_tingkat.' - '.$kelas->nama_kelas" icon="icon-[lucide--wallet]"
    :breadcrumb="['Keuangan', 'Tunggakan & Siswa', 'Kelas']" keterangan="Sisa tagihan tiap siswa aktif di kelas ini.">
    <a href="{{ route('keuangan.index') }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kembali</a>
</x-page-header>

@include('layout._pesan')

<x-card :padding="false">
    @if ($siswa->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada siswa aktif di kelas ini.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th class="text-right">Ditagih</th>
                    <th class="text-right">Dibayar</th>
                    <th class="text-right">Sisa</th>
                    <th class="text-right">Lewat tempo</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($siswa as $s)
                @php($r = $rekap->get($s->id_siswa))
                <tr>
                    <td>
                        <div class="font-medium">{{ $s->nama }}</div>
                        <div class="text-xs text-base-content/50">{{ $s->nisn }}</div>
                    </td>
                    <td class="text-right tabular-nums">{{ $rp($r->ditagih ?? 0) }}</td>
                    <td class="text-right tabular-nums">{{ $rp($r->dibayar ?? 0) }}</td>
                    <td class="text-right font-medium tabular-nums">
                        @if (($r->sisa ?? 0) > 0) {{ $rp($r->sisa) }} @else <span class="badge badge-success badge-soft badge-sm">Lunas</span> @endif
                    </td>
                    <td @class(['text-right tabular-nums', 'text-warning' => ($r->lewat ?? 0) > 0])>{{ $rp($r->lewat ?? 0) }}</td>
                    <td class="text-right whitespace-nowrap">
                        @include('keuangan._whatsapp', ['s' => $s, 'w' => $wa->get($s->id_siswa)])
                        <a href="{{ route('keuangan.siswa', $s) }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--hand-coins] size-4"></span> Buka</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>Jumlah</th>
                    <th class="text-right tabular-nums">{{ $rp($rekap->sum('ditagih')) }}</th>
                    <th class="text-right tabular-nums">{{ $rp($rekap->sum('dibayar')) }}</th>
                    <th class="text-right tabular-nums">{{ $rp($rekap->sum('sisa')) }}</th>
                    <th class="text-right tabular-nums">{{ $rp($rekap->sum('lewat')) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</x-card>
@endsection
