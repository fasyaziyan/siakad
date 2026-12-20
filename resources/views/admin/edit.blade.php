@extends('layout.master')
@section('title', 'Siakad | Admin')
@section('content')
<x-page-header judul="Ubah Data Admin" icon="icon-[lucide--shield-user]" :breadcrumb="['Pengaturan', 'Admin', 'Ubah Data Admin']" />

<form action="{{ route('admin.update', $admin->id) }}" method="post">
    @csrf
    <x-card class="max-w-2xl">
        <x-input label="Nama Lengkap" name="name" :value="old('name', $admin->name)" />
        <x-input label="Email" name="email" type="email" :value="old('email', $admin->email)" />
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('admin.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@if (! $admin->is(auth('user')->user()))
@include('partials.reset-password', ['aksi' => route('admin.reset_password', $admin->id)])
@endif
@endsection
