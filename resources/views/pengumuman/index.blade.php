@extends('layout.master')
@section('title', 'Siakad | Pengumuman')
@section('content')
<x-page-header judul="Pengumuman" icon="icon-[lucide--megaphone]" :breadcrumb="['Pengumuman']"
    keterangan="Pengumuman tampil di dashboard dan papan pengumuman guru dan siswa sesuai sasarannya.">
    <a href="{{ route('pengumuman.create') }}" class="btn btn-primary">
        <span class="icon-[lucide--plus] size-4"></span> Tulis pengumuman
    </a>
</x-page-header>

@include('layout._pesan')

<x-card :padding="false">
    @if ($pengumuman->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada pengumuman.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Untuk</th>
                    <th>Tampil</th>
                    <th>Kegiatan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pengumuman as $p)
                <tr>
                    <td>
                        <div class="font-medium">
                            @if ($p->penting)<span class="badge badge-warning badge-soft badge-sm mr-1">Penting</span>@endif
                            {{ $p->judul }}
                        </div>
                        <div class="text-xs text-base-content/50">{{ $p->oleh }}</div>
                    </td>
                    <td class="text-sm">{{ $p->namaSasaran() }}</td>
                    <td class="text-sm whitespace-nowrap">
                        {{ $p->tampil_mulai->format('d-m-Y') }} sampai {{ $p->tampil_sampai?->format('d-m-Y') ?? 'seterusnya' }}
                        @if ($p->sedangTampil())
                        <span class="badge badge-success badge-soft badge-sm">Tampil</span>
                        @endif
                    </td>
                    <td class="text-sm whitespace-nowrap">{{ $p->tanggal_kegiatan?->format('d-m-Y') ?? '-' }}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('pengumuman.edit', $p) }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--pencil] size-4"></span> Ubah</a>
                            <form method="post" action="{{ route('pengumuman.destroy', $p) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
                                @csrf
                                <button class="btn btn-ghost btn-sm text-error"><span class="icon-[lucide--trash-2] size-4"></span> Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4">{{ $pengumuman->links() }}</div>
    @endif
</x-card>
@endsection
