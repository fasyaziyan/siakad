@extends('layout.master')
@section('title', 'Siakad | Impor Excel')
@section('content')
<x-page-header judul="Impor dari Excel" icon="icon-[lucide--file-spreadsheet]" :breadcrumb="['Data master', 'Impor Excel']"
    keterangan="Tambahkan banyak guru atau siswa sekaligus dari file Excel." />

@include('layout._pesan')

<div class="grid max-w-5xl gap-6 lg:grid-cols-2">
    @foreach (\App\Services\Impor\ImporData::JENIS as $jenis => $nama)
    <x-card :judul="'Impor '.$nama">
        <ol class="list-decimal space-y-2 pl-5 text-sm text-base-content/80">
            <li>Unduh template, lalu isi satu baris untuk satu {{ strtolower($nama) }}.
                @if ($jenis === 'siswa')
                Kolom Kelas diisi tingkat dan nama kelas seperti di siakad, misalnya <span class="font-mono">VII A</span>. Buat kelasnya dulu kalau belum ada.
                @else
                Guru tanpa NIP boleh dikosongkan NIP-nya.
                @endif
            </li>
            <li>Unggah filenya. Siakad menampilkan pratinjau dan kesalahan per baris sebelum menyimpan.</li>
            <li>Setelah disimpan, unduh daftar password awal dan bagikan ke {{ strtolower($nama) }}. Password wajib diganti saat login pertama.</li>
        </ol>
        <a href="{{ route('impor.template', $jenis) }}" class="btn btn-outline btn-sm mt-4 w-fit">
            <span class="icon-[lucide--download] size-4"></span> Unduh template {{ strtolower($nama) }}
        </a>
        <form action="{{ route('impor.unggah', $jenis) }}" method="post" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-2 border-t border-base-300 pt-4">
            @csrf
            <input type="file" name="file" accept=".xlsx" class="file-input file-input-sm w-full max-w-xs" aria-label="File Excel {{ strtolower($nama) }}">
            <button type="submit" class="btn btn-primary btn-sm">
                <span class="icon-[lucide--upload] size-4"></span> Unggah dan periksa
            </button>
        </form>
    </x-card>
    @endforeach
</div>
@endsection
