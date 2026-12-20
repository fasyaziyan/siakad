@extends('layout.master')
@section('title', 'Siakad | Ekstrakurikuler')
@section('content')
<x-page-header judul="Ekstrakurikuler" icon="icon-[lucide--tent]" keterangan="Kegiatan yang Anda bina. Isi predikat dan keterangan anggota untuk rapor." />

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse ($ekskul as $e)
    <a href="{{ route('ekskul.anggota', $e) }}" class="card border border-base-300 bg-base-100 p-6 transition hover:border-primary">
        <h2 class="font-semibold">{{ $e->nama }}</h2>
        <p class="text-sm text-base-content/60">{{ $jumlah[$e->id] ?? 0 }} anggota semester ini</p>
    </a>
    @empty
    <p class="text-base-content/60">Belum ada ekstrakurikuler yang Anda bina.</p>
    @endforelse
</div>
@endsection
