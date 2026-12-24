@extends('layout.master')
@section('title', 'Siakad | Pratinjau e-Rapor')
@section('content')
@php
    $admin = Auth::guard('user')->check();
    $baris = collect($rencana['baris']);
    $terisi = $baris->whereNotNull('nilai')->count();
    $periksa = $baris->filter(fn ($b) => $b['catatan'] !== [])->count();
    $tpKosong = collect($pasangan)->filter(fn ($id) => $id === null)->count();
@endphp
<x-page-header judul="Pratinjau e-Rapor" icon="icon-[lucide--file-spreadsheet]"
    :breadcrumb="$admin ? ['Nilai & rapor', 'Nilai per Mapel', 'e-Rapor'] : ['Daftar Pelajaran', 'e-Rapor']"
    :keterangan="$mapel->nama_mapel.' kelas '.$mapel->kelas?->tingkat?->nama_tingkat.' - '.$mapel->kelas?->nama_kelas.', '.$kurikulum?->tahun_ajaran.' '.$kurikulum?->semester">
    <a href="{{ route('erapor.index', $mapel) }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Unggah file lain
    </a>
</x-page-header>

@include('layout._pesan')

@if ($mapelBeda)
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>Judul file ini "{{ $format->judul }}", tidak menyebut {{ $mapel->nama_mapel }}. Pastikan filenya untuk mapel dan kelas yang benar.</span>
</div>
@endif

<div class="mb-6 grid max-w-3xl gap-4 sm:grid-cols-3">
    <x-stat label="Siswa di file" :nilai="$baris->count()" icon="icon-[lucide--rows-3]" />
    <x-stat label="Nilai terisi" :nilai="$terisi" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
    <x-stat label="Perlu diperiksa" :nilai="$periksa" icon="icon-[lucide--circle-alert]" warna="bg-error/10 text-error" />
</div>

@if ($format->tp !== [])
<form action="{{ route('erapor.pasangkan', [$mapel, $token]) }}" method="post" class="mb-6">
    @csrf
    <x-card judul="Tujuan pembelajaran"
        :keterangan="$tpKosong ? $tpKosong.' TP e-Rapor belum punya pasangan. Pilih TP siakad yang sama artinya, atau biarkan kosong.' : 'Semua TP e-Rapor sudah punya pasangan di siakad.'">
        @if ($tujuan->isEmpty())
        <p class="text-sm text-base-content/70">Mapel ini tidak punya tujuan pembelajaran di siakad, jadi hanya nilai rapor yang diisi. Isi T dan R sendiri di file.</p>
        @else
        <div class="space-y-3">
            @foreach ($format->tp as $kode => $tp)
            <div class="grid gap-2 md:grid-cols-2 md:items-center">
                <div class="text-sm">
                    <span class="badge badge-soft badge-sm {{ $pasangan[$kode] ? 'badge-success' : 'badge-warning' }}">{{ $kode }}</span>
                    {{ $tp['teks'] ?: 'Teks TP tidak ada di file' }}
                </div>
                <select name="tp[{{ $loop->index }}]" class="select select-sm w-full" aria-label="Pasangan {{ $kode }}">
                    <option value="">Tidak dipasangkan</option>
                    @foreach ($tujuan as $t)
                    <option value="{{ $t->id }}" @selected($pasangan[$kode] === (int) $t->id)>TP{{ $loop->iteration }}: {{ Str::limit($t->deskripsi, 90) }}</option>
                    @endforeach
                </select>
            </div>
            @endforeach
        </div>
        <div class="mt-4 flex justify-end">
            <button type="submit" class="btn btn-sm">Terapkan pasangan</button>
        </div>
        @endif
    </x-card>
</form>
@endif

@if ($rencana['tidakAda'])
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>Punya nilai di siakad tetapi tidak ada di file: {{ implode(', ', $rencana['tidakAda']) }}.</span>
</div>
@endif

<x-card :padding="false" judul="Isi yang akan ditulis"
    keterangan="T: TP mencapai kriteria. R: TP di bawah kriteria, atau yang terendah kalau semuanya sudah mencapai kriteria.">
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>NISN</th>
                    <th>Nama di file</th>
                    <th class="text-center">Nilai</th>
                    @foreach ($format->tp as $kode => $tp)
                    <th class="text-center" title="{{ $tp['teks'] }}">{{ $kode }}</th>
                    @endforeach
                    <th class="min-w-64">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                <tr @class(['bg-error/5' => ! $b['cocok']])>
                    <td class="text-base-content/60">{{ $b['nisn'] }}</td>
                    <td class="font-medium">{{ $b['nama'] ?: '-' }}</td>
                    <td class="text-center font-semibold tabular-nums">{{ $b['nilai'] ?? '-' }}</td>
                    @foreach ($format->tp as $kode => $tp)
                    <td class="text-center">{{ $b['tanda'][$kode] ?? '-' }}</td>
                    @endforeach
                    <td class="text-sm">
                        @foreach ($b['catatan'] as $c)
                        <div @class(['text-error' => ! $b['cocok']])>{{ $c }}</div>
                        @endforeach
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-base-300 p-6">
        <p class="text-sm text-base-content/60">Sel bertanda "-" dibiarkan seperti di file asli.</p>
        @if ($terisi)
        <a href="{{ route('erapor.unduh', [$mapel, $token]) }}" class="btn btn-primary">
            <span class="icon-[lucide--download] size-4"></span> Unduh file terisi
        </a>
        @endif
    </div>
</x-card>
@endsection
