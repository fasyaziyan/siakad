@extends('layout.master')
@section('title', 'Siakad | Tabungan Kelas')
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header :judul="'Tabungan '.$kelas->tingkat?->nama_tingkat.' - '.$kelas->nama_kelas" icon="icon-[lucide--piggy-bank]"
    :breadcrumb="['Keuangan', 'Tabungan', 'Kelas']" keterangan="Saldo tabungan tiap siswa aktif di kelas ini.">
    <a href="{{ route('tabungan.index') }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kembali</a>
</x-page-header>

<x-card :padding="false" class="max-w-4xl">
    @if ($baris->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada siswa aktif di kelas ini.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th class="text-right">Saldo</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                <tr>
                    <td>
                        <div class="font-medium">{{ $b->siswa->nama }}</div>
                        <div class="text-xs text-base-content/50">{{ $b->siswa->nisn }}</div>
                    </td>
                    <td class="text-right font-medium tabular-nums">{{ $rp($b->saldo) }}</td>
                    <td class="text-right">
                        <a href="{{ route('tabungan.siswa', $b->siswa) }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--piggy-bank] size-4"></span> Buka</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>Jumlah</th>
                    <th class="text-right tabular-nums">{{ $rp($baris->sum('saldo')) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</x-card>
@endsection
