@extends('layout.master')
@section('title', 'Siakad | Kurikulum')
@section('content')
<x-page-header judul="Tambah Data Kurikulum" icon="icon-[lucide--layers]" :breadcrumb="['Data master', 'Kurikulum', 'Tambah Data Kurikulum']" />

<form action="{{ route('kurikulum.store') }}" method="post">
    @csrf
    <x-card class="max-w-3xl">
        @include('kurikulum._form', [
            'terkunci' => false,
            'tahun_ajaran1' => old('tahun_ajaran1'),
            'tahun_ajaran2' => old('tahun_ajaran2'),
            'semester' => old('semester'),
        ])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('kurikulum.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
