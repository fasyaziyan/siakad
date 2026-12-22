@extends('layout.master')
@section('title', 'Siakad | Tingkat')
@section('content')
<x-page-header judul="Tambah Data Tingkat" icon="icon-[lucide--chart-no-axes-column]" :breadcrumb="['Data master', 'Tingkat', 'Tambah Data Tingkat']" />
<form action="{{ route('tingkat.store') }}" method="post">
    @csrf
    <x-card class="max-w-xl">
        <x-select label="Nama Tingkat" name="nama_tingkat">
            <option value="" disabled @selected(! old('nama_tingkat'))>Pilih tingkat</option>
            @foreach ($pilihan as $nama)
            <option value="{{ $nama }}" @selected(old('nama_tingkat') === $nama)>{{ $nama }}</option>
            @endforeach
        </x-select>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('tingkat.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
