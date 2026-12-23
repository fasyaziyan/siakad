@extends('layout.master')
@section('title', 'Siakad | Rapor belum lengkap')
@section('content')
@php
    $namaKelas = trim($kelas->tingkat?->nama_tingkat.' '.$kelas->nama_kelas);
    $kembali = $dari === 'semester' ? route('semester.index') : route('rapor_kelas.index', ['kuri' => $idKuri]);
@endphp
<x-page-header :judul="'Terbitkan rapor '.$namaKelas" icon="icon-[lucide--send]" :breadcrumb="['Nilai & rapor', 'Akhir Semester', 'Terbitkan rapor']" />
@include('layout._pesan')

<x-card class="max-w-3xl">
    @if ($kurang->isEmpty())
    <p>Rapor kelas {{ $namaKelas }} sudah lengkap semua.</p>
    @else
    <div class="flex items-start gap-3">
        <span class="icon-[lucide--triangle-alert] mt-0.5 size-6 shrink-0 text-warning"></span>
        <div>
            <h2 class="text-lg font-semibold">{{ $kurang->count() }} rapor kelas {{ $namaKelas }} belum lengkap</h2>
            <p class="text-sm text-base-content/70">Kalau diterbitkan sekarang, bagian ini kosong di rapor yang dibuka orang tua.</p>
        </div>
    </div>
    <div class="mt-2 max-h-[28rem] overflow-auto rounded-box border border-base-300">
        <table class="table">
            <thead class="bg-base-200">
                <tr>
                    <th>Siswa</th>
                    <th>Yang belum diisi</th>
                    <th>Diisi oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kurang as $baris)
                @foreach ($baris->bagian as [$apa, $oleh])
                <tr>
                    <td class="font-medium">{{ $loop->first ? $baris->siswa->nama : '' }}</td>
                    <td>{{ $apa }}</td>
                    <td class="text-base-content/70">{{ $oleh }}</td>
                </tr>
                @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    <form method="post" action="{{ route('rapor_kelas.terbitkan') }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="peringatan" value="1">
        <input type="hidden" name="dari" value="{{ $dari }}">
        <input type="hidden" name="id_kelas" value="{{ $kelas->id_kelas }}">
        <input type="hidden" name="id_kuri" value="{{ $idKuri }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        @if ($kurang->isNotEmpty())
        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" class="checkbox checkbox-sm checkbox-primary mt-0.5" name="tetap" value="1" required>
            <span>Saya tetap ingin menerbitkan rapor yang belum lengkap</span>
        </label>
        @endif
        <div class="flex flex-wrap justify-end gap-2 border-t border-base-300 pt-4">
            <button @class(['btn', 'btn-primary' => $kurang->isEmpty(), 'btn-ghost' => $kurang->isNotEmpty()])>{{ $kurang->isEmpty() ? 'Terbitkan' : 'Tetap terbitkan' }}</button>
            <a href="{{ $kembali }}" @class(['btn', 'btn-primary' => $kurang->isNotEmpty(), 'btn-ghost' => $kurang->isEmpty()])>{{ $kurang->isEmpty() ? 'Kembali' : 'Kembali dan lengkapi' }}</a>
        </div>
    </form>
</x-card>
@endsection
