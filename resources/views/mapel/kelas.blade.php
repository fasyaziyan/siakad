@extends('layout.master')
@section('title', 'Siakad | Penugasan Mengajar')
@section('content')
@php
    $nama = trim(($kelas->tingkat?->nama_tingkat ?? '').' '.$kelas->nama_kelas);
@endphp
<x-page-header :judul="'Mapel Kelas '.$nama" icon="icon-[lucide--book-open]" :breadcrumb="['Guru & pelajaran', 'Penugasan Mengajar', $nama]"
    keterangan="Centang mapel yang diajarkan di kelas ini dan pilih gurunya.">
    <a class="btn btn-ghost" href="{{ route('mapel.index') }}">Kembali</a>
</x-page-header>

@include('layout._pesan')

@if ($sumber)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--copy] size-5"></span>
    <span>Isian disalin dari kelas {{ $sumber->tingkat?->nama_tingkat }} {{ $sumber->nama_kelas }}. Periksa, lalu tekan Simpan. Belum ada yang tersimpan.</span>
</div>
@endif

@if ($katalog->isEmpty())
<x-card>
    <p class="text-base-content/70">Katalog mata pelajaran masih kosong.</p>
    <a href="{{ route('mata-pelajaran.create') }}" class="btn btn-primary mt-4 w-fit">Tambah Mata Pelajaran</a>
</x-card>
@else
<form action="{{ route('mapel.simpan_kelas', $kelas) }}" method="post">
    @csrf
    <x-card :padding="false">
        <x-slot:aksi>
            @if ($kelasLain->isNotEmpty())
            <label class="text-sm text-base-content/70" for="salin">Salin dari kelas</label>
            <select class="select select-sm w-44" id="salin" onchange="if (this.value) window.location = this.value">
                <option value="">Pilih kelas</option>
                @foreach ($kelasLain as $k)
                <option value="{{ route('mapel.kelas', ['kelas' => $kelas, 'salin' => $k->id_kelas]) }}" @selected($sumber?->id_kelas === $k->id_kelas)>{{ $k->tingkat?->nama_tingkat }} {{ $k->nama_kelas }}</option>
                @endforeach
            </select>
            @endif
        </x-slot:aksi>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-16 text-center">Ajar</th>
                        <th class="w-28">Kode</th>
                        <th>Mata Pelajaran</th>
                        <th class="w-80">Guru Pengajar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($katalog as $mp)
                    @php
                        $sekarang = $mapelKelas->get($mp->id);
                        $guruTerpilih = old("mapel.{$mp->id}.guru", $isian->get($mp->id));
                        $dicentang = old('mapel') !== null ? (bool) old("mapel.{$mp->id}.ajar") : $isian->has($mp->id);
                    @endphp
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="checkbox checkbox-sm" name="mapel[{{ $mp->id }}][ajar]" value="1" @checked($dicentang) aria-label="Ajarkan {{ $mp->nama }}">
                        </td>
                        <td class="font-mono text-sm">{{ $mp->kode }}</td>
                        <td>
                            <span class="font-medium">{{ $mp->nama }}</span>
                            @if ($sekarang && $sekarang->jumlahNilai() > 0)
                            <span class="block text-xs text-base-content/60">Sudah ada nilai: kalau tidak dicentang, mapel ini dinonaktifkan di kelas ini, bukan dihapus.</span>
                            @endif
                            @error("mapel.{$mp->id}.ajar")<span class="block text-sm text-error">{{ $message }}</span>@enderror
                        </td>
                        <td>
                            <select name="mapel[{{ $mp->id }}][guru]" @class(['select select-sm w-full', 'select-error' => $errors->has("mapel.{$mp->id}.guru")]) aria-label="Guru {{ $mp->nama }}">
                                <option value="">Pilih guru</option>
                                @foreach ($guru as $g)
                                <option value="{{ $g->id_guru }}" @selected($guruTerpilih === $g->id_guru)>{{ $g->nama_guru }}{{ $g->aktif ? '' : ' (nonaktif)' }}</option>
                                @endforeach
                            </select>
                            @error("mapel.{$mp->id}.guru")<span class="block text-sm text-error">{{ $message }}</span>@enderror
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex justify-end gap-2 border-t border-base-300 p-6">
            <a href="{{ route('mapel.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endif
@endsection
