@extends('layout.master')
@section('title', 'Siakad | Jenis Tagihan')
@section('content')
<x-page-header judul="Jenis Tagihan" icon="icon-[lucide--tags]" :breadcrumb="['Keuangan', 'Jenis Tagihan']"
    keterangan="SPP, daftar ulang, seragam dan tagihan lain yang dipungut sekolah.">
    <a href="{{ route('keuangan.jenis.create') }}" class="btn btn-primary">
        <span class="icon-[lucide--plus] size-4"></span> Tambah jenis
    </a>
</x-page-header>

@include('layout._pesan')

<x-card :padding="false">
    @if ($jenis->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada jenis tagihan. Contoh: SPP (bulanan), Daftar ulang (sekali), Seragam (sekali).</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Periode</th>
                    <th class="text-right">Nominal bawaan</th>
                    <th class="text-right">Tagihan terbit</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($jenis as $j)
                <tr @class(['opacity-60' => ! $j->aktif])>
                    <td class="font-medium">{{ $j->nama }} @unless ($j->aktif)<span class="badge badge-ghost badge-sm">Nonaktif</span>@endunless</td>
                    <td>{{ $j->namaPeriode() }}</td>
                    <td class="text-right tabular-nums">{{ $j->rupiah() }}</td>
                    <td class="text-right tabular-nums">{{ $j->tagihan_count }}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('keuangan.jenis.edit', $j) }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--pencil] size-4"></span> Ubah</a>
                            <form method="post" action="{{ route('keuangan.jenis.aktif', $j) }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm">{{ $j->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>

@include('keuangan._bendahara')
@endsection
