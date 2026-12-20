@extends('layout.master')
@section('title', 'Siakad | Tingkat')
@section('content')
<x-page-header judul="Tambah Data Tingkat" icon="icon-[lucide--chart-no-axes-column]" :breadcrumb="['Data master', 'Tingkat', 'Tambah Data Tingkat']" />
<form action="{{ route('tingkat.store') }}" method="post">
    @csrf
    <x-card class="max-w-xl">
        <x-input label="Nama Tingkat" name="nama_tingkat" :value="old('nama_tingkat')" />
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('tingkat.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
