@extends('layout.master')
@section('title', 'Siakad | Pengumuman')
@section('content')
<x-page-header judul="Ubah Pengumuman" icon="icon-[lucide--megaphone]" :breadcrumb="['Pengumuman', 'Ubah']" />

@include('layout._pesan')

<form action="{{ route('pengumuman.update', $pengumuman) }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('pengumuman._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('pengumuman.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
