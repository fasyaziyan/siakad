@extends('layout.master')
@section('title', 'Siakad | Ekstrakurikuler')
@section('content')
<x-page-header judul="Ekstrakurikuler" icon="icon-[lucide--tent]" :breadcrumb="['Nilai & rapor', 'Ekstrakurikuler']"
    keterangan="Kegiatan ekstrakurikuler, pembina dan anggotanya. Predikat dan keterangan anggota tampil di rapor.">
    <a class="btn btn-primary" href="{{ route('ekskul.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Ekstrakurikuler
    </a>
</x-page-header>

@if (session('gagal'))
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>{{ session('gagal') }}</span>
</div>
@endif

<x-card judul="Daftar kegiatan" :padding="false">
    <x-slot:aksi>
        <form method="get" class="flex items-center gap-2">
            <label class="text-sm text-base-content/70" for="filter_status">Tampilkan</label>
            <select class="select select-sm w-36" id="filter_status" name="status" onchange="this.form.submit()">
                @foreach (\App\Models\Ekstrakurikuler::FILTER_AKTIF as $kode => $nama)
                <option value="{{ $kode }}" @selected($status === $kode)>{{ $nama }}</option>
                @endforeach
            </select>
        </form>
    </x-slot:aksi>
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Pembina</th>
                    <th class="text-center">Anggota semester ini</th>
                    <th class="w-40 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ekskul as $e)
                <tr>
                    <td class="font-medium">
                        {{ $e->nama }}
                        @if ($e->wajib)
                        <span class="badge badge-primary badge-soft badge-sm ml-1">Wajib</span>
                        @endif
                        @unless ($e->aktif)
                        <span class="badge badge-neutral badge-soft badge-sm ml-1">Nonaktif</span>
                        @endunless
                    </td>
                    <td>{{ $e->pembina?->nama_guru ?? '-' }}</td>
                    <td class="text-center">{{ $jumlah[$e->id] ?? 0 }} siswa</td>
                    <td>
                        <div class="flex justify-center gap-1">
                            <a href="{{ route('ekskul.anggota', $e) }}" class="btn btn-ghost btn-sm" aria-label="Anggota {{ $e->nama }}"><span class="icon-[lucide--users-round] size-4"></span> Anggota</a>
                            <a href="{{ route('ekskul.edit', $e) }}" class="btn btn-ghost btn-sm btn-square" title="Ubah" aria-label="Ubah {{ $e->nama }}"><span class="icon-[lucide--pencil] size-4"></span></a>
                            <a href="#" class="btn btn-ghost btn-sm btn-square text-error" title="Hapus" aria-label="Hapus {{ $e->nama }}" data-hapus="{{ route('ekskul.destroy', $e) }}"><span class="icon-[lucide--trash-2] size-4"></span></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-10 text-center text-base-content/60">
                        Belum ada ekstrakurikuler. Sekolah wajib menyediakan minimal Pramuka.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
@section('script')
<x-flash />
@endsection
