@extends('layout.master')
@section('title', 'Siakad | Ekstrakurikuler')
@section('content')
<x-page-header judul="Ubah Ekstrakurikuler" icon="icon-[lucide--tent]" :breadcrumb="['Nilai & rapor', 'Ekstrakurikuler', 'Ubah']" />

<form action="{{ route('ekskul.update', $ekstrakurikuler) }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('ekstrakurikuler._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('ekskul.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.status-master', ['aksi' => route('ekskul.aktif', $ekstrakurikuler), 'aktif' => $ekstrakurikuler->aktif, 'jenis' => 'ekstrakurikuler',
    'akibat' => 'Ekstrakurikuler nonaktif tidak bisa ditambah anggota baru dan hilang dari menu pembina. Nilai yang sudah ada tetap di rapor.'])
@endsection
