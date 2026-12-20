@extends('pengelola.layout')
@section('title', 'Sekolah')
@section('content')
<x-page-header judul="Sekolah" icon="icon-[lucide--school]" :breadcrumb="['Pengelola', 'Sekolah']">
    <a href="{{ route('pengelola.sekolah.create') }}" class="btn btn-primary">
        <span class="icon-[lucide--plus] size-4"></span> Tambah sekolah
    </a>
</x-page-header>

@include('pengelola._pesan')

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat label="Sekolah aktif" :nilai="$sekolah->where('aktif', true)->count().' dari '.$sekolah->count()" icon="icon-[lucide--school]" />
    <x-stat label="Siswa aktif" :nilai="$pemakaian->sum('siswa')" icon="icon-[lucide--users]" warna="bg-info/10 text-info" />
    <x-stat label="Guru" :nilai="$pemakaian->sum('guru')" icon="icon-[lucide--contact-round]" warna="bg-success/10 text-success" />
</div>

<x-card :padding="false">
    @if ($sekolah->isEmpty())
    <p class="p-6 text-base-content/60">Belum ada sekolah. Tambah sekolah pertama dengan tombol di atas.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Sekolah</th>
                    <th>Status</th>
                    <th class="text-right">Admin</th>
                    <th class="text-right">Guru</th>
                    <th class="text-right">Siswa aktif</th>
                    <th class="text-right">Kelas</th>
                    <th class="text-right">Nilai terisi</th>
                    <th>Nilai terakhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sekolah as $s)
                @php($p = $pemakaian[$s->id])
                <tr>
                    <td>
                        <a href="{{ route('pengelola.sekolah.show', $s) }}" class="link link-hover font-medium">{{ $s->nama }}</a>
                        <div class="text-xs text-base-content/60">{{ $s->host() ?? $s->slug }} · {{ $s->namaJenjang() }} · {{ $s->namaNaungan() }}</div>
                    </td>
                    <td>
                        @if ($s->aktif)
                        <span class="badge badge-success badge-soft">Aktif</span>
                        @else
                        <span class="badge badge-error badge-soft">Dihentikan</span>
                        @endif
                    </td>
                    <td class="text-right tabular-nums">{{ $p['admin'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['guru'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['siswa'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['kelas'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['nilai'] }}</td>
                    <td class="text-sm text-base-content/70">{{ $p['nilai_terakhir']?->translatedFormat('j M Y') ?? 'Belum ada' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>
@endsection
