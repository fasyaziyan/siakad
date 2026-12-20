@extends('layout.master')
@section('title', 'Siakad | Impor Excel')
@section('content')
@php
    $nama = \App\Services\Impor\ImporData::JENIS[$jenis];
    $kolom = \App\Services\Impor\ImporData::kolom($jenis);
    $tampil = $jenis === 'siswa' ? ['nisn', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'kelas', 'nis'] : ['nama_guru', 'jenis_kelamin', 'email', 'nip', 'nuptk'];
    $salah = $baris->count() - $siap;
@endphp
<x-page-header :judul="'Pratinjau Impor '.$nama" icon="icon-[lucide--file-spreadsheet]" :breadcrumb="['Data master', 'Impor Excel', 'Pratinjau']" />

<div class="mb-6 grid max-w-3xl gap-4 sm:grid-cols-3">
    <x-stat label="Baris di file" :nilai="$baris->count()" icon="icon-[lucide--rows-3]" />
    <x-stat label="Siap disimpan" :nilai="$siap" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
    <x-stat label="Ada kesalahan" :nilai="$salah" icon="icon-[lucide--circle-alert]" warna="bg-error/10 text-error" />
</div>

<x-card :padding="false" :judul="$salah ? 'Baris dengan kesalahan tidak ikut disimpan' : 'Semua baris siap disimpan'"
    :keterangan="$salah ? 'Perbaiki di Excel lalu unggah lagi, atau simpan yang sudah benar dulu dan impor sisanya nanti.' : null">
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th class="w-16">Baris</th>
                    @foreach ($tampil as $k)
                    <th>{{ $kolom[$k][0] }}</th>
                    @endforeach
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris->sortByDesc(fn ($b) => count($b['galat']))->values() as $b)
                <tr @class(['bg-error/5' => $b['galat']])>
                    <td class="text-base-content/60">{{ $b['no'] }}</td>
                    @foreach ($tampil as $k)
                    <td>{{ $b['data'][$k] ?? '-' }}</td>
                    @endforeach
                    <td>
                        @if ($b['galat'])
                        <ul class="space-y-0.5 text-sm text-error">
                            @foreach ($b['galat'] as $g)
                            <li>{{ $g }}</li>
                            @endforeach
                        </ul>
                        @else
                        <span class="badge badge-success badge-soft badge-sm">Siap</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-base-300 p-6">
        <a href="{{ route('impor.index') }}" class="btn btn-ghost">Batal</a>
        @if ($siap)
        <form action="{{ route('impor.simpan', [$jenis, $token]) }}" method="post">
            @csrf
            <button type="submit" class="btn btn-primary">Simpan {{ $siap }} {{ strtolower($nama) }}</button>
        </form>
        @endif
    </div>
</x-card>
@endsection
