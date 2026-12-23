@extends('layout.master')
@section('title', 'Siakad | Akhir Semester')
@section('content')
@php
    $lalu = 'Semester '.$menunggu->lalu->semester.' '.$menunggu->lalu->tahun_ajaran;
    $sekarang = 'Semester '.$menunggu->sekarang->semester.' '.$menunggu->sekarang->tahun_ajaran;
@endphp
<x-page-header judul="Akhir Semester" icon="icon-[lucide--flag]" :breadcrumb="['Nilai & rapor', 'Akhir Semester']"
    keterangan="Tinggal satu langkah lagi sebelum tahun ajaran baru dimulai.">
    <span class="badge badge-primary badge-soft badge-lg">{{ $lalu }}</span>
    <a href="{{ route('rapor_kelas.index', ['kuri' => $menunggu->lalu->id_kuri]) }}" class="btn btn-ghost btn-sm">Rapor semester ini</a>
</x-page-header>
@include('layout._pesan')

<ol class="max-w-4xl space-y-3">
    <x-langkah nomor="4" :judul="$lalu.' sudah ditutup'" selesai
        :keterangan="'Rapor sudah dikunci dan semua kelas sudah memakai '.$sekarang.'.'" />
    <x-langkah nomor="5" judul="Kenaikan kelas dan kelulusan"
        keterangan="Pindahkan siswa ke kelas barunya dan catat yang lulus. Mulai dari tingkat tertinggi, dan selesaikan sebelum guru mengisi nilai semester baru.">
        <div class="overflow-x-auto rounded-box border border-base-300">
            <table class="table">
                <thead class="bg-base-200">
                    <tr>
                        <th>Kelas</th>
                        <th>Belum dipindahkan</th>
                        <th>Siswa baru di kelas ini</th>
                        <th class="text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($menunggu->kelas as $baris)
                    <tr>
                        <td class="font-medium whitespace-nowrap">{{ trim($baris->kelas->tingkat?->nama_tingkat.' '.$baris->kelas->nama_kelas) }}</td>
                        <td class="whitespace-nowrap tabular-nums">
                            @if ($baris->belum > 0)
                            {{ $baris->belum }} siswa
                            @else
                            <span class="badge badge-success badge-soft">Selesai</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap tabular-nums">{{ $baris->pindahan }} siswa</td>
                        <td class="text-right">
                            @if ($baris->belum > 0)
                            <a href="{{ route('semester.kenaikan', ['kelas' => $baris->kelas->id_kelas]) }}" class="btn btn-primary btn-sm whitespace-nowrap">Naikkan atau luluskan</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-base-content/60">Siswa yang tinggal kelas dibiarkan di kelasnya.</p>
            <form method="post" action="{{ route('semester.selesai_kenaikan') }}" onsubmit="return confirm('Tandai selesai? Siswa yang belum dipindahkan tetap di kelasnya.')">
                @csrf
                <button class="btn btn-outline border-base-300 btn-sm">Kenaikan kelas sudah selesai</button>
            </form>
        </div>
    </x-langkah>
</ol>
@endsection
