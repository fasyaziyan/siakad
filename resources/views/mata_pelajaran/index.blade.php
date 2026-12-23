@extends('layout.master')
@section('title', 'Siakad | Mata Pelajaran')
@section('content')
<x-page-header judul="Mata Pelajaran" icon="icon-[lucide--library]" :breadcrumb="['Guru & pelajaran', 'Mata Pelajaran']"
    keterangan="Daftar mata pelajaran sekolah. Mapel tiap kelas dan gurunya diatur di Penugasan Mengajar.">
    <a class="btn btn-primary" href="{{ route('mata-pelajaran.create') }}">
        <span class="icon-[lucide--plus] size-4"></span> Tambah Mata Pelajaran
    </a>
</x-page-header>

@if (session('gagal'))
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>{{ session('gagal') }}</span>
</div>
@endif

<x-card judul="Katalog mata pelajaran" :padding="false">
    <x-slot:aksi>
        <form method="get" class="flex items-center gap-2">
            <label class="text-sm text-base-content/70" for="filter_status">Tampilkan</label>
            <select class="select select-sm w-36" id="filter_status" name="status" onchange="this.form.submit()">
                @foreach (\App\Models\MataPelajaran::FILTER_AKTIF as $kode => $nama)
                <option value="{{ $kode }}" @selected($status === $kode)>{{ $nama }}</option>
                @endforeach
            </select>
        </form>
    </x-slot:aksi>
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-20 text-center">Urutan</th>
                    <th class="w-28">Kode</th>
                    <th>Nama</th>
                    <th>Kelompok</th>
                    <th class="text-center">Kriteria</th>
                    <th class="text-center">Diajarkan di</th>
                    <th class="w-28 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mataPelajaran as $mp)
                <tr>
                    <td class="text-center text-base-content/60">{{ $mp->urutan }}</td>
                    <td class="font-mono text-sm">{{ $mp->kode }}</td>
                    <td class="font-medium">
                        {{ $mp->nama }}
                        @unless ($mp->aktif)
                        <span class="badge badge-neutral badge-soft badge-sm ml-1">Nonaktif</span>
                        @endunless
                    </td>
                    <td>{{ $mp->namaKelompok() }}</td>
                    <td class="text-center tabular-nums">{{ $mp->kriteria ?? $kriteriaBawaan }}@if ($mp->kriteria === null) <span class="text-xs text-base-content/50">(bawaan)</span>@endif</td>
                    <td class="text-center">{{ $mp->jumlah_kelas }} kelas</td>
                    <td>
                        <div class="flex justify-center gap-1">
                            <a href="{{ route('mata-pelajaran.edit', $mp) }}" class="btn btn-ghost btn-sm btn-square" title="Ubah" aria-label="Ubah {{ $mp->nama }}"><span class="icon-[lucide--pencil] size-4"></span></a>
                            <a href="#" class="btn btn-ghost btn-sm btn-square text-error" title="Hapus" aria-label="Hapus {{ $mp->nama }}" data-hapus="{{ route('mata-pelajaran.destroy', $mp) }}"><span class="icon-[lucide--trash-2] size-4"></span></a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-base-content/60">
                        Belum ada mata pelajaran. Tambahkan dulu sebelum mengatur mapel tiap kelas.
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
