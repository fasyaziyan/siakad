@extends('layout.master')
@section('title', 'Siakad | Mata Pelajaran')
@section('content')
<x-page-header judul="Tambah Mata Pelajaran" icon="icon-[lucide--library]" :breadcrumb="['Guru & pelajaran', 'Mata Pelajaran', 'Tambah']" />

<form action="{{ route('mata-pelajaran.store') }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('mata_pelajaran._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('mata-pelajaran.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
