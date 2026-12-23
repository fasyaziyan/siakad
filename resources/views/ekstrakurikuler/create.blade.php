@extends('layout.master')
@section('title', 'Siakad | Ekstrakurikuler')
@section('content')
<x-page-header judul="Tambah Ekstrakurikuler" icon="icon-[lucide--tent]" :breadcrumb="['Nilai & rapor', 'Ekstrakurikuler', 'Tambah']" />

<form action="{{ route('ekskul.store') }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('ekstrakurikuler._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('ekskul.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
