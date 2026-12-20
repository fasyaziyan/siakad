@extends('layout.master')
@section('title', 'Siakad | Persiapan Sekolah')
@section('content')
@php
    $selesai = collect($langkah)->where('selesai', true)->count();
    $total = count($langkah);
    $berikut = collect($langkah)->firstWhere('selesai', false);
    $aksiOtomatis = ['tingkat' => route('persiapan.tingkat'), 'mapel' => route('persiapan.katalog')];
@endphp
<x-page-header judul="Persiapan Sekolah" icon="icon-[lucide--list-checks]" :breadcrumb="['Pengaturan', 'Persiapan Sekolah']"
    keterangan="Langkah menyiapkan siakad untuk sekolah ini, dari identitas sampai mapel dan guru tiap kelas." />

@include('layout._pesan')

<x-card class="mb-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-lg font-semibold">{{ $selesai }} dari {{ $total }} langkah selesai</p>
            <p class="text-sm text-base-content/60">
                @if ($berikut)
                Berikutnya: {{ $berikut['judul'] }}.
                @else
                Sekolah ini siap dipakai. Halaman ini tetap bisa dibuka untuk mengecek data.
                @endif
            </p>
        </div>
        <progress class="progress progress-primary w-56" value="{{ $selesai }}" max="{{ $total }}"></progress>
    </div>
</x-card>

<ol class="max-w-4xl space-y-3">
    @foreach ($langkah as $l)
    <li @class(['card border bg-base-100', 'border-base-300' => $l['selesai'] || $l !== $berikut, 'border-primary' => ! $l['selesai'] && $l === $berikut])>
        <div class="card-body flex-row flex-wrap items-center gap-4 p-5">
            @if ($l['selesai'])
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-success/15 text-success" aria-label="Selesai">
                <span class="icon-[lucide--check] size-5"></span>
            </span>
            @else
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-base-200 font-semibold text-base-content/70">{{ $loop->iteration }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <h2 class="font-semibold">{{ $l['judul'] }}</h2>
                <p class="text-sm text-base-content/70">{{ $l['keterangan'] }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($l['otomatis'])
                <form action="{{ $aksiOtomatis[$l['kunci']] }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">{{ $l['otomatis'] }}</button>
                </form>
                @endif
                @if ($l['tautan'])
                <a href="{{ $l['tautan'][0] }}" @class(['btn btn-sm', 'btn-outline' => ! $l['selesai'] && ! $l['otomatis'], 'btn-ghost' => $l['selesai'] || $l['otomatis']])>{{ $l['tautan'][1] }}</a>
                @endif
            </div>
        </div>
    </li>
    @endforeach
</ol>
@endsection
