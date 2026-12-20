@extends('layout.master')
@section('title', 'Siakad | Akun Orang Tua')
@section('content')
<x-page-header judul="Akun Orang Tua Dibuat" icon="icon-[lucide--users]" :breadcrumb="['Akun Orang Tua', 'Password awal']"
    keterangan="Bagikan login dan password awal ke setiap orang tua. Mereka wajib mengganti password saat login pertama." />

<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--triangle-alert] size-5"></span>
    <span>Daftar password ini hanya bisa diunduh sekali dan hilang dalam 30 menit. Simpan baik-baik, karena isinya data login orang tua.</span>
</div>

<x-card :judul="count($akun).' akun baru'" :padding="false">
    <x-slot:aksi>
        <a href="{{ route('orang-tua.password', $token) }}" class="btn btn-primary btn-sm"><span class="icon-[lucide--download] size-4"></span> Unduh Excel</a>
    </x-slot:aksi>
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr><th>Nama</th><th>Anak</th><th>Login (nomor HP)</th><th>Password awal</th></tr>
            </thead>
            <tbody>
                @foreach ($akun as $a)
                <tr>
                    <td class="font-medium">{{ $a['nama'] }}</td>
                    <td class="text-sm">{{ $a['anak'] }}</td>
                    <td class="font-mono">{{ $a['login'] }}</td>
                    <td class="font-mono">{{ $a['password'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
<div class="mt-6"><a href="{{ route('orang-tua.index') }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kembali ke daftar</a></div>
@endsection
