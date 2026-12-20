@extends('layout.master')
@section('title', 'Siakad | Impor Excel')
@section('content')
@php
    $nama = \App\Services\Impor\ImporData::JENIS[$jenis];
@endphp
<x-page-header :judul="'Impor '.$nama.' Selesai'" icon="icon-[lucide--file-spreadsheet]" :breadcrumb="['Data master', 'Impor Excel', 'Selesai']" />

@if ($akun === null)
<x-card class="max-w-3xl">
    <p>Daftar password awal sudah diunduh atau sudah kedaluwarsa (30 menit). Kalau hilang, buat password baru per akun dari halaman ubah {{ strtolower($nama) }}.</p>
    <a href="{{ route($jenis.'.index') }}" class="btn btn-primary mt-4 w-fit">Ke daftar {{ strtolower($nama) }}</a>
</x-card>
@else
<x-card class="max-w-4xl" :judul="count($akun).' '.strtolower($nama).' ditambahkan'"
    :keterangan="session('dilewati') ? session('dilewati').' baris dengan kesalahan dilewati.' : null">
    <div role="alert" class="alert alert-warning alert-soft">
        <span class="icon-[lucide--key-round] size-5"></span>
        <span>Unduh daftar password awal sekarang. Daftar ini hanya bisa diunduh sekali dan hilang setelah 30 menit. Simpan di tempat aman dan bagikan ke masing-masing {{ strtolower($nama) }}.</span>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('impor.password', [$jenis, $token]) }}" class="btn btn-primary">
            <span class="icon-[lucide--download] size-4"></span> Unduh daftar password (Excel)
        </a>
        <a href="{{ route($jenis.'.index') }}" class="btn btn-ghost">Ke daftar {{ strtolower($nama) }}</a>
    </div>
</x-card>
@endif
@endsection
