@extends('layout.master')
@section('title', 'Siakad | Kokurikuler')
@section('content')
<x-page-header judul="Kokurikuler" icon="icon-[lucide--sprout]" keterangan="Kegiatan yang Anda koordinasi. Isi capaian tiap siswa untuk rapor." />

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse ($kegiatan as $k)
    <a href="{{ route('kokurikuler.nilai', $k) }}" class="card border border-base-300 bg-base-100 p-6 transition hover:border-primary">
        <h2 class="font-semibold">{{ $k->nama }}</h2>
        <p class="text-sm text-base-content/60">{{ $k->kurikulum?->tahun_ajaran }} {{ $k->kurikulum?->semester }} · {{ $k->nilai_count }} siswa dinilai</p>
    </a>
    @empty
    <p class="text-base-content/60">Belum ada kegiatan kokurikuler yang Anda koordinasi.</p>
    @endforelse
</div>
@endsection
