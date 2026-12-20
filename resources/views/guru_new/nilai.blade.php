@extends('layout.master')
@section('title', 'Siakad | Input Nilai')
@section('content')
@php
    // Baris yang bisa diisi (rapot belum dikunci). Ringkasan awal dihitung di
    // server; selagi guru mengetik, angkanya diperbarui resources/js/form-nilai.js.
    $bisaDiisi = $detnilai->reject(fn ($data) => in_array((string) $data->id_siswa, $terkunci, true))->values();
    $nilaiAwal = $bisaDiisi->map(fn ($data, $i) => old('nilai.'.$i, $data->nilai));
    $belumDinilai = $nilaiAwal->filter(fn ($n) => $n === null || $n === '')->count();
    $diBawahKkm = $kkm === null ? 0 : $nilaiAwal->filter(fn ($n) => is_numeric($n) && $n < $kkm)->count();
    $nomorInput = 0;
@endphp
<x-page-header :judul="'Input Nilai '.$mapel->nama_mapel" icon="icon-[lucide--pencil-line]" :breadcrumb="['Daftar Pelajaran', 'Input Nilai']">
    <a href="{{ route('raport.mapel') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>
<div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Kelas" :nilai="$mapel->kelas->tingkat->nama_tingkat.' - '.$mapel->kelas->nama_kelas" icon="icon-[lucide--school]" warna="bg-violet-100 text-violet-700" />
    <x-stat label="Jumlah Siswa" :nilai="$jml.' Siswa'" icon="icon-[lucide--users-round]" warna="bg-emerald-100 text-emerald-700" />
    <x-stat label="Laki-laki / Perempuan" :nilai="$siswa->where('jenis_kelamin', 'Laki-laki')->count().' / '.$siswa->where('jenis_kelamin', 'Perempuan')->count()" icon="icon-[lucide--venus-and-mars]" warna="bg-sky-100 text-sky-700" />
    <x-stat label="KKM" :nilai="$kkm ?? '-'" icon="icon-[lucide--target]" warna="bg-amber-100 text-amber-700" />
</div>
<form action="{{ route('nilai.store') }}" method="post" data-form-nilai data-kkm="{{ $kkm }}">
    @csrf
    <input type="hidden" name="id_mapel[]" value="{{ $mapel->id_mapel }}">
    <x-card :judul="'Mata Pelajaran '.$mapel->nama_mapel">
        @if ($errors->any())
        <div role="alert" class="alert alert-error alert-soft mb-4">
            <span class="icon-[lucide--circle-alert] size-5"></span>
            <span>Nilai belum disimpan. Perbaiki kotak yang ditandai merah, lalu simpan lagi.</span>
        </div>
        @endif

        @if ($bisaDiisi->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm" data-ringkasan>
            <span class="badge badge-error badge-soft"><span data-jumlah="kosong">{{ $belumDinilai }}</span> belum dinilai</span>
            @if ($kkm !== null)
            <span class="badge badge-warning badge-soft"><span data-jumlah="kurang">{{ $diBawahKkm }}</span> di bawah KKM ({{ $kkm }})</span>
            @else
            <span class="hidden" data-jumlah="kurang">0</span>
            @endif
            <span class="text-base-content/60">dari {{ $bisaDiisi->count() }} siswa. Isi angka bulat 0 sampai 100, kosongkan kalau belum ada nilai. Tekan Enter untuk pindah ke siswa berikutnya.</span>
        </div>
        @endif

        <div class="overflow-x-auto rounded-box border border-base-300">
            <table class="table tabel-nilai">
                <thead class="bg-base-200">
                    <tr>
                        <th class="w-14 text-center">No</th>
                        <th>Nama Siswa</th>
                        <th class="w-40 text-center">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detnilai as $data)
                    @if (in_array((string) $data->id_siswa, $terkunci, true))
                    {{-- Rapot dikunci: hanya ditampilkan, tidak ikut dikirim. --}}
                    <tr class="bg-base-200/50">
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $data->nama }} <span class="badge badge-ghost badge-sm ml-1"><span class="icon-[lucide--lock] size-3"></span>(rapot dikunci)</span></td>
                        <td class="text-center font-semibold tabular-nums">{{ $data->nilai }}</td>
                    </tr>
                    @continue
                    @endif
                    @php($i = $nomorInput++)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="font-medium">
                            <input type="hidden" name="id_siswa[{{ $i }}]" value="{{ $data->id_siswa }}">
                            {{ $data->nama }}
                        </td>
                        <td class="text-center">
                            <div class="inline-flex flex-col items-center">
                                <x-input-nilai :name="'nilai['.$i.']'" :value="old('nilai.'.$i, $data->nilai)" :kkm="$kkm"
                                    :error="$errors->first('nilai.'.$i)" :label="'Nilai '.$data->nama" />
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($bisaDiisi->isNotEmpty())
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">
                <span class="icon-[lucide--save] size-4"></span> Simpan Nilai
            </button>
        </div>
        @endif
    </x-card>
</form>
@endsection
