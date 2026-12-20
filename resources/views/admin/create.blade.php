@extends('layout.master')
@section('title', 'Siakad | Admin')
@section('content')
<x-page-header judul="Tambah Data Admin" icon="icon-[lucide--shield-user]" :breadcrumb="['Pengaturan', 'Admin', 'Tambah Data Admin']" />

<form action="{{ route('admin.store') }}" method="post">
    @csrf
    <x-card class="max-w-2xl">
        <x-input label="Nama Lengkap" name="name" :value="old('name')" />
        <x-input label="Email" name="email" type="email" :value="old('email')" />
        <x-input label="Password" name="password" :value="old('password')" />
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('admin.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
