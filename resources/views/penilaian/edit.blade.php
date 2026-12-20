@extends('layout.master')
@section('title', 'Siakad | Pengaturan Penilaian')
@section('content')
<x-page-header judul="Pengaturan Penilaian" icon="icon-[lucide--sliders-horizontal]" :breadcrumb="['Pengaturan', 'Penilaian']" />

@include('layout._pesan')

@php
    $batas = $penilaian->batasPredikat();
@endphp
<form action="{{ route('penilaian.update') }}" method="post">
    @csrf
    <div class="grid max-w-4xl gap-6">
        <x-card judul="Kriteria ketercapaian" keterangan="Nilai di bawah kriteria ditandai di input nilai, rapor dan dashboard.">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-input label="Kriteria bawaan" name="kriteria" type="number" min="0" max="100" :value="old('kriteria', $penilaian->kriteria())"
                    bantuan="Dipakai mata pelajaran yang kriterianya dikosongkan di bawah." />
            </div>
        </x-card>

        <x-card judul="Predikat" keterangan="Batas bawah tiap predikat. Nilai di bawah batas C mendapat predikat D.">
            <div class="grid gap-x-6 md:grid-cols-3">
                @foreach (\App\Support\Penilaian::PREDIKAT as $huruf)
                <x-input :label="'Predikat '.$huruf.' mulai'" :name="'predikat['.$huruf.']'" type="number" min="0" max="100"
                    :value="old('predikat.'.$huruf, $batas[$huruf])" />
                @endforeach
            </div>
            @error('predikat')
            <p class="text-sm text-error">{{ $message }}</p>
            @enderror
        </x-card>

        <x-card judul="Nilai akhir" keterangan="Untuk mapel yang memakai tujuan pembelajaran (TP). Mapel tanpa TP diisi nilai akhirnya langsung oleh guru.">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-input label="Bobot rata-rata nilai TP (%)" name="bobot_tp" type="number" min="0" max="100" :value="old('bobot_tp', $penilaian->bobotTp())"
                    :bantuan="'Sisanya ('.$penilaian->bobotSas().'% sekarang) untuk sumatif akhir semester. Kalau salah satunya belum diisi, nilai yang ada dipakai penuh.'" />
            </div>
        </x-card>

        <x-card judul="Kriteria per mata pelajaran" keterangan="Kosongkan untuk memakai kriteria bawaan. Rapor yang sudah dikunci tetap memakai kriteria saat dikunci.">
            @if ($mataPelajaran->isEmpty())
            <p class="text-sm text-base-content/60">Belum ada mata pelajaran aktif. Tambahkan dulu di menu <a class="link" href="{{ route('mata-pelajaran.index') }}">Mata Pelajaran</a>.</p>
            @else
            <div class="overflow-x-auto rounded-box border border-base-300">
                <table class="table">
                    <thead class="bg-base-200">
                        <tr>
                            <th class="w-24">Kode</th>
                            <th>Mata Pelajaran</th>
                            <th class="w-40 text-center">Kriteria</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mataPelajaran as $mp)
                        <tr>
                            <td class="font-mono text-sm text-base-content/60">{{ $mp->kode }}</td>
                            <td class="font-medium">{{ $mp->nama }}</td>
                            <td>
                                <input type="number" min="0" max="100" class="input input-sm w-full text-center @error('kriteria_mapel.'.$mp->id) input-error @enderror"
                                    name="kriteria_mapel[{{ $mp->id }}]" value="{{ old('kriteria_mapel.'.$mp->id, $mp->kriteria) }}"
                                    placeholder="{{ $penilaian->kriteria() }}" aria-label="Kriteria {{ $mp->nama }}" autocomplete="off">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
            <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </x-card>
    </div>
</form>
@endsection
