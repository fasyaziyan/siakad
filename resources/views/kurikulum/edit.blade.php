@extends('layout.master')
@section('title', 'Siakad | Tahun Ajaran')
@section('content')
<x-page-header judul="Ubah Tahun Ajaran" icon="icon-[lucide--layers]" :breadcrumb="['Pengaturan', 'Tahun Ajaran', 'Ubah Tahun Ajaran']" />

@if ($terkunci)
<div role="alert" class="alert alert-warning alert-soft mb-6 max-w-3xl items-start">
    <span class="icon-[lucide--lock] size-5"></span>
    <span>Semester ini sudah dipakai untuk nilai atau rapot, jadi tahun ajaran dan semesternya tidak bisa
        diedit lagi supaya rapot lama tidak ikut berubah. Untuk semester baru, buat yang baru lewat
        <a class="link" href="{{ route('kurikulum.create') }}">Tambah Tahun Ajaran</a>.</span>
</div>
@endif
<form action="{{ route('kurikulum.update', $kurikulum->id_kuri) }}" method="post">
    @csrf
    <x-card class="max-w-3xl">
        @include('kurikulum._form', [
            'tahun_ajaran1' => old('tahun_ajaran1', $tahun_ajaran1),
            'tahun_ajaran2' => old('tahun_ajaran2', $tahun_ajaran2),
            'semester' => old('semester', $kurikulum->semester),
        ])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('kurikulum.index') }}" class="btn btn-ghost">{{ $terkunci ? 'Kembali' : 'Batal' }}</a>
            @unless ($terkunci)
            <button type="submit" class="btn btn-primary">Simpan</button>
            @endunless
        </div>
    </x-card>
</form>
@endsection
