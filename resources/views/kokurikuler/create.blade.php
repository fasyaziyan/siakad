@extends('layout.master')
@section('title', 'Siakad | Kokurikuler')
@section('content')
<x-page-header judul="Tambah Kegiatan Kokurikuler" icon="icon-[lucide--sprout]" :breadcrumb="['Nilai & Rapot', 'Kokurikuler', 'Tambah']" />

<form action="{{ route('kokurikuler.store') }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('kokurikuler._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('kokurikuler.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
