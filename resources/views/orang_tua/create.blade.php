@extends('layout.master')
@section('title', 'Siakad | Akun Orang Tua')
@section('content')
<x-page-header judul="Tambah Akun Orang Tua" icon="icon-[lucide--users]" :breadcrumb="['Akun Orang Tua', 'Tambah']" />

@include('layout._pesan')

<form action="{{ route('orang-tua.store') }}" method="post">
    @csrf
    <x-card class="max-w-4xl" keterangan="Password awal dibuat acak dan ditampilkan sekali setelah disimpan. Orang tua wajib menggantinya saat login pertama.">
        @include('orang_tua._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('orang-tua.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
