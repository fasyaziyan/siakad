@extends('layout.master')
@section('title', 'Siakad | Mata Pelajaran')
@section('content')
<x-page-header judul="Ubah Mata Pelajaran" icon="icon-[lucide--library]" :breadcrumb="['Guru & pelajaran', 'Mata Pelajaran', 'Ubah']" />

<form action="{{ route('mata-pelajaran.update', $mataPelajaran) }}" method="post">
    @csrf
    <x-card class="max-w-4xl">
        @include('mata_pelajaran._form')
        <p class="mt-2 text-sm text-base-content/60">Nama baru ikut berubah di semua kelas yang memakai mata pelajaran ini. Rapor yang sudah dikunci tetap memakai nama lama.</p>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('mata-pelajaran.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.status-master', ['aksi' => route('mata-pelajaran.aktif', $mataPelajaran), 'aktif' => $mataPelajaran->aktif, 'jenis' => 'mata pelajaran',
    'akibat' => 'Mata pelajaran nonaktif tidak bisa dipilih untuk kelas. Kelas yang sudah memakainya tidak berubah; nonaktifkan mapel di kelas itu kalau tidak diajarkan lagi.'])
@endsection
