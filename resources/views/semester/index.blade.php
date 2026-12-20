@extends('layout.master')
@section('title', 'Siakad | Semester')
@section('content')
<x-page-header judul="Semester" icon="icon-[lucide--calendar-check]" :breadcrumb="['Pengaturan', 'Semester']">
    <a href="{{ route('semester.kenaikan') }}" class="btn btn-outline border-base-300">
        <span class="icon-[lucide--trending-up] size-4"></span> Kenaikan kelas
    </a>
</x-page-header>
@include('layout._pesan')
<x-card judul="Semester berjalan" class="mb-6">
    @if ($semester->count() > 1)
    <div role="alert" class="alert alert-warning alert-soft mb-4">
        <span class="icon-[lucide--triangle-alert] size-5"></span>
        <span>Kelas memakai lebih dari satu semester. Tutup semester yang lama ke semester yang sama supaya seluruh sekolah memakai satu semester.</span>
    </div>
    @endif
    <div class="overflow-x-auto rounded-box border border-base-300">
        <table class="table">
            <thead class="bg-base-200">
                <tr>
                    <th>Semester</th>
                    <th class="text-center">Kelas</th>
                    <th class="text-center">Siswa</th>
                    <th class="text-center">Rapot dikunci</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($semester as $item)
                <tr>
                    <td class="font-medium">{{ $item->kurikulum->tahun_ajaran }} {{ $item->kurikulum->semester }}</td>
                    <td class="text-center tabular-nums">{{ $item->kelas }}</td>
                    <td class="text-center tabular-nums">{{ $item->siswa }}</td>
                    <td class="text-center tabular-nums">{{ $item->terkunci }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-8 text-center text-base-content/50">Belum ada kelas yang memakai semester.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
<x-card judul="Tutup semester">
    <p class="text-sm text-base-content/70">Semua rapot semester ini dikunci: nilai dan catatan wali tidak bisa diubah lagi, dan kelas, wali, nama mapel serta kriteria tiap mapel dibekukan. Setelah itu semua kelas pindah ke semester tujuan dan siswa tetap di kelasnya. Di akhir tahun ajaran, naikkan siswa lewat <a class="link link-primary" href="{{ route('semester.kenaikan') }}">Kenaikan kelas</a> setelah langkah ini.</p>
    @if ($tujuan->isEmpty())
    <p class="mt-3 text-error">Belum ada semester tujuan yang kosong. Buat dulu kurikulum untuk semester berikutnya di menu <a class="link" href="{{ route('kurikulum.index') }}">Kurikulum</a>.</p>
    @else
    <form action="{{ route('semester.tutup') }}" method="post" class="mt-3">
        @csrf
        <div class="grid gap-x-6 md:grid-cols-2">
            <x-select label="Semester yang ditutup" name="asal">
                @foreach ($semester as $item)
                <option value="{{ $item->kurikulum->id_kuri }}">{{ $item->kurikulum->tahun_ajaran }} {{ $item->kurikulum->semester }}</option>
                @endforeach
            </x-select>
            <x-select label="Pindah ke semester" name="tujuan">
                @foreach ($tujuan as $item)
                <option value="{{ $item->id_kuri }}">{{ $item->tahun_ajaran }} {{ $item->semester }}</option>
                @endforeach
            </x-select>
        </div>
        <label class="mt-3 flex items-start gap-3 text-sm">
            <input type="checkbox" class="checkbox checkbox-sm checkbox-primary mt-0.5" name="konfirmasi" value="1">
            <span>Saya sudah memastikan semua nilai dan catatan semester ini lengkap.</span>
        </label>
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-error">
                <span class="icon-[lucide--lock] size-4"></span> Tutup semester
            </button>
        </div>
    </form>
    @endif
</x-card>
@endsection
