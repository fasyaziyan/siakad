@extends('layout.master')
@section('title', 'Siakad | Kelengkapan Rapor')
@section('content')
@php
    $namaKelas = $kelas->tingkat?->nama_tingkat.' - '.$kelas->nama_kelas;
    $semester = trim($kurikulum?->tahun_ajaran.' '.$kurikulum?->semester);
    $lengkap = $kelengkapan->where('lengkap', true)->count();
@endphp
<x-page-header :judul="'Rapor '.$namaKelas" icon="icon-[lucide--list-checks]" :breadcrumb="[$admin ? 'Akhir Semester' : 'Wali kelas', 'Kelengkapan']" :keterangan="$semester">
    <a href="{{ $admin ? (request('dari') === 'semester' ? route('semester.index') : route('rapor_kelas.index', ['kuri' => $idKuri])) : route('wali.index_rapot') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
    <a href="{{ route('rapor_kelas.leger', ['kelas' => $kelas->id_kelas, 'kuri' => $idKuri]) }}" class="btn btn-outline border-base-300">
        <span class="icon-[lucide--sheet] size-4"></span> Leger
    </a>
    @if ($kelengkapan->isNotEmpty())
    <a href="{{ route('rapor_kelas.cetak', ['kelas' => $kelas->id_kelas, 'kuri' => $idKuri]) }}" class="btn btn-primary" target="_blank">
        <span class="icon-[lucide--printer] size-4"></span> Cetak satu kelas
    </a>
    @endif
</x-page-header>

<div role="alert" @class(['alert alert-soft mb-6', 'alert-success' => $penerbitan, 'alert-info' => ! $penerbitan])>
    <span class="icon-[lucide--info] size-5"></span>
    <span>
        @if ($penerbitan)
        Rapor kelas ini sudah diterbitkan{{ $penerbitan->tanggalRapor() ? ' dengan tanggal '.$penerbitan->tanggalRapor() : '' }}, jadi siswa sudah bisa membukanya.
        @else
        Rapor kelas ini belum diterbitkan, jadi siswa belum bisa membukanya.{{ $admin ? '' : ' Admin menerbitkannya setelah rapor lengkap.' }}
        @endif
    </span>
</div>

<x-card judul="Kelengkapan per siswa" :keterangan="$lengkap.' dari '.$kelengkapan->count().' siswa sudah lengkap.'">
    @if ($kelengkapan->isEmpty())
    <p class="py-8 text-center text-base-content/50">Kelas ini tidak punya siswa di semester ini.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <th>Nama</th>
                    <th class="text-center">Nilai terisi</th>
                    <th>Yang belum</th>
                    <th class="w-20 text-center">Rapor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kelengkapan as $baris)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="font-medium">{{ $baris->siswa->nama }}</td>
                    <td class="text-center">{{ $baris->terisi }} / {{ $baris->mapel }}</td>
                    <td>
                        @if ($baris->lengkap)
                        <span class="badge badge-success badge-soft">Lengkap</span>
                        @else
                        <div class="flex flex-wrap gap-1">
                            @foreach ($baris->kurang as $kurang)
                            <span class="badge badge-warning badge-soft">{{ $kurang }}</span>
                            @endforeach
                        </div>
                        @endif
                    </td>
                    <td class="text-center">
                        <a href="{{ $admin ? route('nilai.showadmin', ['siswa' => $baris->siswa->id_siswa, 'kuri' => $idKuri]) : route('wali.detail_rapot', ['siswa' => $baris->siswa->id_siswa, 'kuri' => $idKuri]) }}"
                            class="btn btn-ghost btn-sm btn-square" title="Lihat rapor" aria-label="Lihat rapor {{ $baris->siswa->nama }}">
                            <span class="icon-[lucide--eye] size-4"></span>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>
@endsection
