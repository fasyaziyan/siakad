@extends('layout.master')
@section('title', 'Siakad | Rekap Presensi')
@section('content')
@php
    $namaKelas = trim(($kelas->tingkat?->nama_tingkat ?? '').' - '.$kelas->nama_kelas, ' -');
    $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$bulan->month - 1].' '.$bulan->year;
@endphp
<x-page-header :judul="'Rekap Presensi '.$namaKelas" icon="icon-[lucide--table]" :breadcrumb="['Presensi Harian', $namaKelas, 'Rekap']"
    :keterangan="$namaBulan.'. Hanya tanggal yang sudah diisi yang tampil.'">
    <a href="{{ route('presensi.isi', $kelas) }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>

<form method="get" action="{{ route('presensi.rekap', $kelas) }}" class="mb-6 flex items-center gap-2">
    <a href="{{ route('presensi.rekap', [$kelas, 'bulan' => $bulan->subMonth()->format('Y-m')]) }}" class="btn btn-ghost btn-sm btn-square" aria-label="Bulan sebelumnya">
        <span class="icon-[lucide--chevron-left] size-4"></span>
    </a>
    <input type="month" name="bulan" class="input input-sm w-44" value="{{ $bulan->format('Y-m') }}" aria-label="Bulan" onchange="this.form.submit()">
    <a href="{{ route('presensi.rekap', [$kelas, 'bulan' => $bulan->addMonth()->format('Y-m')]) }}" class="btn btn-ghost btn-sm btn-square" aria-label="Bulan berikutnya">
        <span class="icon-[lucide--chevron-right] size-4"></span>
    </a>
</form>

<x-card :judul="$tanggal->count().' hari tercatat'" :padding="false">
    @if ($tanggal->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada presensi di bulan ini.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th class="sticky left-0 bg-base-100">Nama</th>
                    @foreach ($tanggal as $t)
                    <th class="text-center tabular-nums">{{ $t->day }}</th>
                    @endforeach
                    @foreach (\App\Models\Presensi::STATUS as $kode => $nama)
                    <th class="text-center" title="{{ $nama }}">{{ $kode }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($baris as $b)
                <tr>
                    <td class="sticky left-0 bg-base-100 font-medium whitespace-nowrap">{{ $b->siswa->nama }}</td>
                    @foreach ($tanggal as $t)
                    @php
                        $p = $b->status[$t->toDateString()] ?? null;
                    @endphp
                    <td @class(['text-center', 'text-info font-semibold' => $p?->status === 'S', 'text-warning font-semibold' => $p?->status === 'I', 'text-error font-semibold' => $p?->status === 'A', 'text-base-content/40' => $p?->status === 'H'])
                        @if ($p?->keterangan) title="{{ $p->keterangan }}" @endif>{{ $p ? ($p->status === 'H' ? '•' : $p->status) : '' }}</td>
                    @endforeach
                    @foreach (\App\Models\Presensi::STATUS as $kode => $nama)
                    <td class="text-center tabular-nums">{{ $b->jumlah[$kode] }}</td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="px-6 py-3 text-xs text-base-content/60">• hadir, S sakit, I izin, A alpa. Arahkan kursor ke kode untuk melihat keterangannya.</p>
    @endif
</x-card>
@endsection
