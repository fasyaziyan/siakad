@extends('layout.master')
@section('title', 'Siakad | Beranda Orang Tua')
@section('content')
<x-page-header judul="Beranda" icon="icon-[lucide--house]" :keterangan="'Selamat datang, '.$ortu->nama.'.'" />

<x-card judul="Anak" :padding="false" class="mb-6">
    @if ($anak->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada anak yang tertaut ke akun ini. Hubungi admin sekolah.</p>
    @else
    <ul class="divide-y divide-base-300">
        @foreach ($anak as $a)
        <li>
            <a href="{{ route('ortu.anak', $a) }}" class="flex items-center gap-4 px-6 py-4 hover:bg-base-200/50">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary/10 text-primary">
                    <span class="icon-[lucide--graduation-cap] size-5"></span>
                </span>
                <span class="flex-1">
                    <span class="block font-medium">{{ $a->nama }}</span>
                    <span class="block text-sm text-base-content/60">Kelas {{ $a->kelas?->tingkat?->nama_tingkat }} - {{ $a->kelas?->nama_kelas }} · NISN {{ $a->nisn }}</span>
                </span>
                <span class="icon-[lucide--chevron-right] size-5 text-base-content/40"></span>
            </a>
        </li>
        @endforeach
    </ul>
    @endif
</x-card>

@if ($anakLulus->isNotEmpty())
<x-card judul="Sudah lulus atau keluar" keterangan="Rapor yang sudah terbit masih bisa dibuka dan dicetak sampai tanggal di bawah." :padding="false" class="mb-6">
    <ul class="divide-y divide-base-300">
        @foreach ($anakLulus as $a)
        <li>
            <a href="{{ route('ortu.anak', $a) }}" class="flex items-center gap-4 px-6 py-4 hover:bg-base-200/50">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-base-200 text-base-content/60">
                    <span class="icon-[lucide--graduation-cap] size-5"></span>
                </span>
                <span class="flex-1">
                    <span class="block font-medium">{{ $a->nama }}</span>
                    <span class="block text-sm text-base-content/60">{{ $a->namaStatus() }} · rapor bisa dibuka sampai {{ \App\Support\AksesLulus::sampai($a)?->translatedFormat('j F Y') }}</span>
                </span>
                <span class="icon-[lucide--chevron-right] size-5 text-base-content/40"></span>
            </a>
        </li>
        @endforeach
    </ul>
</x-card>
@endif

@if ($pengumuman !== null)
<div class="grid gap-6 xl:grid-cols-3">
    <x-card judul="Pengumuman" :padding="false" class="xl:col-span-2">
        @include('pengumuman._daftar', ['rutePengumuman' => 'ortu.pengumuman'])
    </x-card>
    <x-card judul="Agenda" :padding="false">
        @include('pengumuman._agenda', ['rutePengumuman' => 'ortu.pengumuman'])
    </x-card>
</div>
@endif
@endsection
