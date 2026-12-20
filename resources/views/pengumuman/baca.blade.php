@extends('layout.master')
@section('title', 'Siakad | '.$pengumuman->judul)
@section('content')
<x-page-header :judul="$pengumuman->judul" icon="icon-[lucide--megaphone]" :breadcrumb="['Pengumuman']"
    :keterangan="\App\Models\PenerbitanRapor::tanggalIndonesia($pengumuman->tampil_mulai)">
    <a href="{{ route('pengumuman.papan') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Semua pengumuman
    </a>
</x-page-header>

<x-card class="max-w-3xl">
    @if ($pengumuman->tanggal_kegiatan)
    <div class="mb-4 flex items-center gap-2 text-sm">
        <span class="icon-[lucide--calendar-days] size-4 text-primary"></span>
        Tanggal kegiatan: <span class="font-medium">{{ \App\Models\PenerbitanRapor::tanggalIndonesia($pengumuman->tanggal_kegiatan) }}</span>
    </div>
    @endif
    <div class="leading-relaxed whitespace-pre-line">{{ $pengumuman->isi }}</div>
</x-card>
@endsection
