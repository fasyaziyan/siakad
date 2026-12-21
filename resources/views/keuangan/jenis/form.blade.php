@extends('layout.master')
@section('title', 'Siakad | Jenis Tagihan')
@section('content')
<x-page-header :judul="$jenis ? 'Ubah Jenis Tagihan' : 'Tambah Jenis Tagihan'" icon="icon-[lucide--tags]" :breadcrumb="['Keuangan', 'Jenis Tagihan', $jenis ? 'Ubah' : 'Tambah']" />

@include('layout._pesan')

<form action="{{ $jenis ? route('keuangan.jenis.update', $jenis) : route('keuangan.jenis.store') }}" method="post">
    @csrf
    <x-card class="max-w-3xl">
        <div class="grid gap-x-6 md:grid-cols-2">
            <x-input label="Nama" name="nama" :value="old('nama', $jenis?->nama)" maxlength="60" placeholder="SPP" penuh />
            <x-select label="Periode" name="periode" bantuan="Bulanan diterbitkan per bulan, misalnya SPP. Sekali untuk daftar ulang, seragam, buku.">
                @foreach (\App\Models\JenisTagihan::PERIODE as $kunci => $nama)
                <option value="{{ $kunci }}" @selected(old('periode', $jenis?->periode ?? 'bulanan') === $kunci)>{{ $nama }}</option>
                @endforeach
            </x-select>
            <x-input label="Nominal bawaan" name="nominal" inputmode="numeric" :value="old('nominal', $jenis?->nominal ?: '')" placeholder="150.000"
                bantuan="Bisa diubah saat menerbitkan. Mengubahnya tidak mengubah tagihan yang sudah terbit." />
        </div>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('keuangan.jenis.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
