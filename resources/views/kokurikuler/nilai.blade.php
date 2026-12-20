@extends('layout.master')
@section('title', 'Siakad | Nilai Kokurikuler')
@section('content')
<x-page-header :judul="'Kokurikuler: '.$kokurikuler->nama" icon="icon-[lucide--sprout]" :breadcrumb="['Kokurikuler', $kokurikuler->nama]"
    keterangan="Capaian tiap siswa per dimensi. Deskripsi yang dikosongkan dibuat otomatis dari capaian tertinggi dan terendah.">
    <a href="{{ $admin ? route('kokurikuler.index') : route('kokurikuler.saya') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>

@include('layout._pesan')

@unless ($bolehUbah)
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--calendar-x] size-5"></span>
    <span>Jadwal input nilai sedang ditutup, jadi capaian hanya bisa dilihat.</span>
</div>
@endunless

<form action="{{ route('kokurikuler.simpan_nilai', $kokurikuler) }}" method="post">
    @csrf
    <x-card :judul="$peserta->count().' peserta'" :padding="false">
        <div class="border-b border-base-300 px-6 py-3 text-sm text-base-content/70">
            Capaian: @foreach (\App\Models\Kokurikuler::CAPAIAN as $kode => $nama)<b>{{ $kode }}</b> {{ $nama }}@unless ($loop->last) · @endunless @endforeach
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        @foreach ($kokurikuler->dimensi as $kode)
                        <th class="w-28 text-center" title="{{ \App\Models\Kokurikuler::namaDimensi($kode) }}">{{ \App\Models\Kokurikuler::namaDimensi($kode) }}</th>
                        @endforeach
                        <th class="min-w-72">Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peserta as $s)
                    @php
                        $baris = $nilai->get((string) $s->id_siswa);
                        $capaian = $baris?->capaian ?? [];
                        $otomatis = \App\Models\Kokurikuler::deskripsiOtomatis(array_intersect_key($capaian, array_flip($kokurikuler->dimensi)));
                        $kunci = in_array((string) $s->id_siswa, $terkunci, true);
                    @endphp
                    <tr @class(['bg-base-200/50' => $kunci])>
                        <td class="font-medium">
                            {{ $s->nama }}
                            <div class="text-xs font-normal text-base-content/60">{{ $s->kelas?->tingkat?->nama_tingkat }} - {{ $s->kelas?->nama_kelas }}</div>
                            @if ($kunci)
                            <span class="badge badge-ghost badge-sm"><span class="icon-[lucide--lock] size-3"></span>(rapot dikunci)</span>
                            @endif
                        </td>
                        @foreach ($kokurikuler->dimensi as $kode)
                        <td class="text-center">
                            @if ($kunci || ! $bolehUbah)
                            {{ $capaian[$kode] ?? '-' }}
                            @else
                            <select class="select select-sm w-24" name="capaian[{{ $s->id_siswa }}][{{ $kode }}]" aria-label="{{ \App\Models\Kokurikuler::namaDimensi($kode) }} {{ $s->nama }}">
                                <option value="">-</option>
                                @foreach (\App\Models\Kokurikuler::CAPAIAN as $kodeCapaian => $namaCapaian)
                                <option value="{{ $kodeCapaian }}" title="{{ $namaCapaian }}" @selected(old('capaian.'.$s->id_siswa.'.'.$kode, $capaian[$kode] ?? null) === $kodeCapaian)>{{ $kodeCapaian }}</option>
                                @endforeach
                            </select>
                            @endif
                        </td>
                        @endforeach
                        <td>
                            @if ($kunci || ! $bolehUbah)
                            <span class="text-sm">{{ $baris?->deskripsi ?? $otomatis }}</span>
                            @else
                            <textarea class="textarea textarea-sm w-full" rows="2" name="deskripsi[{{ $s->id_siswa }}]" maxlength="1000"
                                placeholder="{{ $otomatis ?? 'Dibuat otomatis setelah capaian diisi' }}" aria-label="Deskripsi {{ $s->nama }}">{{ old('deskripsi.'.$s->id_siswa, $baris?->deskripsi) }}</textarea>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ count($kokurikuler->dimensi) + 2 }}" class="py-10 text-center text-base-content/60">Belum ada peserta. Pilih kelas yang semesternya sama dengan kegiatan ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bolehUbah && $peserta->isNotEmpty())
        <div class="flex justify-end border-t border-base-300 p-4">
            <button type="submit" class="btn btn-primary"><span class="icon-[lucide--save] size-4"></span> Simpan</button>
        </div>
        @endif
    </x-card>
</form>
@endsection
