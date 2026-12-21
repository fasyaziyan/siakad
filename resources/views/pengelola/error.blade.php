@extends('pengelola.layout')
@section('title', 'Error')
@section('content')
<x-page-header judul="Error aplikasi" icon="icon-[lucide--bug]" :breadcrumb="['Pengelola', 'Error']"
    keterangan="Error dari semua sekolah, digabung per hari. Disimpan {{ $hari }} hari. Rincian lengkapnya ada di storage/logs/laravel.log di server.">
    @if (! $semua && $error->isNotEmpty())
    <form action="{{ route('pengelola.error.selesai-semua') }}" method="post" onsubmit="return confirm('Tandai semua error sebagai selesai?')">
        @csrf
        <button type="submit" class="btn btn-sm">Tandai semua selesai</button>
    </form>
    @endif
</x-page-header>

@include('pengelola._pesan')

<div class="mb-4 flex gap-2">
    <a href="{{ route('pengelola.error') }}" @class(['btn btn-sm', 'btn-active' => ! $semua])>Belum selesai</a>
    <a href="{{ route('pengelola.error', ['semua' => 1]) }}" @class(['btn btn-sm', 'btn-active' => $semua])>Semua</a>
</div>

<x-card :padding="false">
    @if ($error->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">{{ $semua ? 'Belum ada error tercatat.' : 'Tidak ada error yang belum selesai.' }}</p>
    @else
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Terakhir</th>
                    <th>Sekolah</th>
                    <th>Error</th>
                    <th class="text-right">Jumlah</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($error as $e)
                <tr>
                    <td class="whitespace-nowrap text-sm">
                        {{ \App\Support\WaktuSekolah::tampil($e->terakhir_at)?->format('d-m-Y H:i') }}
                        @if ($e->jumlah > 1 && $e->pertama_at)
                        <div class="text-xs text-base-content/50">sejak {{ \App\Support\WaktuSekolah::tampil($e->pertama_at)->format('H:i') }}</div>
                        @endif
                    </td>
                    <td class="text-sm">{{ $e->sekolah?->nama ?? '-' }}</td>
                    <td class="text-sm">
                        <div class="font-mono text-xs text-base-content/60">{{ class_basename($e->kelas) }} · {{ $e->lokasi }}</div>
                        <div class="break-all">{{ \Illuminate\Support\Str::limit($e->pesan, 300) }}</div>
                        <div class="text-xs text-base-content/50">{{ $e->alamat }}@if ($e->peran) · {{ $e->peran }}@endif</div>
                    </td>
                    <td class="text-right tabular-nums">{{ $e->jumlah }}</td>
                    <td class="text-right">
                        @if ($e->selesai_at)
                        <span class="badge badge-success badge-soft badge-sm">Selesai</span>
                        @else
                        <form action="{{ route('pengelola.error.selesai', $e) }}" method="post">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-xs">Selesai</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4">{{ $error->links() }}</div>
    @endif
</x-card>
@endsection
