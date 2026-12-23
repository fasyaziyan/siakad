@extends('layout.master')
@section('title', 'Siakad | Kokurikuler')
@section('content')
<x-page-header judul="Ubah Kegiatan Kokurikuler" icon="icon-[lucide--sprout]" :breadcrumb="['Nilai & rapor', 'Kokurikuler', 'Ubah']" />

<form action="{{ route('kokurikuler.update', $kokurikuler) }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('kokurikuler._form')
        <p class="mt-2 text-sm text-base-content/60">Dimensi yang tidak dicentang lagi tidak tampil di halaman nilai; capaian yang sudah diisi untuk dimensi itu tidak dipakai di deskripsi otomatis berikutnya.</p>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('kokurikuler.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
