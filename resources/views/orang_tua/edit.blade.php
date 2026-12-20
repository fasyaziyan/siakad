@extends('layout.master')
@section('title', 'Siakad | Akun Orang Tua')
@section('content')
<x-page-header judul="Ubah Akun Orang Tua" icon="icon-[lucide--users]" :breadcrumb="['Akun Orang Tua', 'Ubah']" />

@include('layout._pesan')

<form action="{{ route('orang-tua.update', $orangTua) }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('orang_tua._form')
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('orang-tua.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.reset-password', ['aksi' => route('orang-tua.reset_password', $orangTua)])

<x-card judul="Hapus akun" class="mt-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-base-content/70">Akun dihapus dan orang tua tidak bisa login lagi. Data anaknya tidak berubah.</p>
        <form action="{{ route('orang-tua.destroy', $orangTua) }}" method="post" onsubmit="return confirm('Hapus akun orang tua ini?')">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm text-error"><span class="icon-[lucide--trash-2] size-4"></span> Hapus akun</button>
        </form>
    </div>
</x-card>
@endsection
