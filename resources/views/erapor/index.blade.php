@extends('layout.master')
@section('title', 'Siakad | Isi Format e-Rapor')
@section('content')
@php($admin = Auth::guard('user')->check())
<x-page-header judul="Isi Format e-Rapor" icon="icon-[lucide--file-spreadsheet]"
    :breadcrumb="$admin ? ['Nilai & rapor', 'Nilai per Mapel', 'e-Rapor'] : ['Daftar Pelajaran', 'e-Rapor']"
    :keterangan="$mapel->nama_mapel.' kelas '.$mapel->kelas?->tingkat?->nama_tingkat.' - '.$mapel->kelas?->nama_kelas">
    <a href="{{ $admin ? route('nilai.showmapel_detail', $mapel) : route('raport.mapel') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>

@include('layout._pesan')

<x-card class="max-w-3xl" judul="Unggah format nilai dari e-Rapor"
    keterangan="Siakad mengisi nilai rapor dan tanda T atau R di file itu, lalu kamu mengunggahnya kembali ke e-Rapor.">
    @if ($semester->isEmpty())
    <div role="alert" class="alert alert-warning alert-soft">
        <span class="icon-[lucide--circle-alert] size-5"></span>
        <span>Mapel ini belum punya nilai di siakad. Isi nilainya dulu.</span>
    </div>
    @else
    <ol class="list-decimal space-y-2 pl-5 text-sm text-base-content/80">
        <li>Di e-Rapor, pastikan tujuan pembelajaran mapel ini sudah diisi.</li>
        <li>Buka <strong>Input Nilai Rapor</strong>, lalu <strong>Import Nilai Rapor</strong>. Pilih kelas dan mapel yang sama, lalu unduh format nilainya.</li>
        <li>Unggah file itu di sini tanpa mengubah kolomnya. Siakad menampilkan isinya untuk diperiksa sebelum diunduh.</li>
    </ol>
    <form action="{{ route('erapor.unggah', $mapel) }}" method="post" enctype="multipart/form-data" class="mt-4 space-y-4 border-t border-base-300 pt-4">
        @csrf
        <x-select label="Semester" name="kuri">
            @foreach ($semester as $s)
            <option value="{{ $s->id_kuri }}" @selected(old('kuri', $idKuri) === $s->id_kuri)>{{ $s->tahun_ajaran }} {{ $s->semester }}</option>
            @endforeach
        </x-select>
        <x-field label="File format nilai" name="file" bantuan="Excel .xlsx atau .xls, paling besar 1 MB.">
            <input type="file" name="file" accept=".xlsx,.xls" class="file-input w-full" aria-label="File format nilai dari e-Rapor">
        </x-field>
        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">
                <span class="icon-[lucide--upload] size-4"></span> Unggah dan periksa
            </button>
        </div>
    </form>
    @endif
</x-card>
@endsection
