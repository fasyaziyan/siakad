@extends('layout.master')
@section('title', 'Siakad | Ganti Password')
@section('content')
<x-page-header judul="Ganti Password" icon="icon-[lucide--key-round]" :breadcrumb="['Akun', 'Ganti Password']" />

@if ($wajib)
<div role="alert" class="alert alert-warning alert-soft mb-6 max-w-xl">
    <span class="icon-[lucide--shield-alert] size-5"></span>
    <span>Password akunmu dibuat oleh admin. Ganti dulu dengan password yang hanya kamu tahu sebelum melanjutkan.</span>
</div>
@endif

@include('layout._pesan')

<x-card class="max-w-xl">
    <form action="{{ route('password.update') }}" method="post">
        @csrf
        <x-input label="Password sekarang" name="password_lama" type="password" />
        <x-input label="Password baru" name="password" type="password" bantuan="Minimal 8 karakter." />
        <x-input label="Ulangi password baru" name="password_confirmation" type="password" />
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">
                <span class="icon-[lucide--key-round] size-4"></span> Simpan password
            </button>
        </div>
    </form>
</x-card>
@endsection
