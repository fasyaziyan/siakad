@extends('layout.master')
@section('title', 'Siakad | Presensi Harian')
@section('content')
<x-page-header judul="Presensi Harian" icon="icon-[lucide--calendar-check-2]" :breadcrumb="['Presensi Harian']"
    keterangan="Isi hadir, sakit, izin dan alpa setiap hari. Jumlahnya mengisi ketidakhadiran di rapor." />

@include('layout._pesan')

<div class="grid gap-6 xl:grid-cols-3">
    <x-card :judul="'Kelas, '.\App\Models\PenerbitanRapor::tanggalIndonesia($tanggal)" :padding="false" class="xl:col-span-2">
        <x-slot:aksi>
            <form method="get" action="{{ route('presensi.index') }}">
                <input type="date" name="tanggal" class="input input-sm" value="{{ $tanggal->toDateString() }}" max="{{ \App\Support\WaktuSekolah::hariIni()->toDateString() }}"
                    aria-label="Tanggal" onchange="this.form.submit()">
            </form>
        </x-slot:aksi>
        @if ($kelas->isEmpty())
        <p class="px-6 py-10 text-center text-base-content/60">Belum ada kelas yang bisa kamu isi presensinya.</p>
        @else
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Wali kelas</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kelas as $k)
                    @php($r = $ringkasan[$k->id_kelas])
                    <tr>
                        <td class="font-medium">{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}</td>
                        <td>{{ $k->guru?->nama_guru ?? '-' }}</td>
                        <td>
                            @if ($r['terisi'] === 0)
                            <span class="badge badge-ghost">Belum diisi</span>
                            @else
                            <span @class(['badge badge-soft', 'badge-success' => $r['terisi'] >= $r['siswa'], 'badge-warning' => $r['terisi'] < $r['siswa']])>
                                {{ $r['terisi'] }} / {{ $r['siswa'] }} siswa
                            </span>
                            @if ($r['tidak_hadir'] > 0)
                            <span class="text-sm text-base-content/60">{{ $r['tidak_hadir'] }} tidak hadir</span>
                            @endif
                            @endif
                        </td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('presensi.rekap', $k) }}" class="btn btn-ghost btn-sm">
                                    <span class="icon-[lucide--table] size-4"></span> Rekap
                                </a>
                                <a href="{{ route('presensi.isi', [$k, 'tanggal' => $tanggal->toDateString()]) }}" class="btn btn-primary btn-sm">
                                    <span class="icon-[lucide--pencil] size-4"></span> Isi
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </x-card>

    @if ($admin)
    <form action="{{ route('presensi.piket') }}" method="post">
        @csrf
        <x-card judul="Guru piket" keterangan="Guru piket bisa mengisi presensi semua kelas, misalnya saat wali kelas berhalangan.">
            <x-field label="Guru">
                <select class="textarea h-56 w-full" name="piket[]" multiple aria-label="Pilih guru piket">
                    @foreach ($guru as $g)
                    <option value="{{ $g->id_guru }}" @selected($piket->contains((string) $g->id_guru))>{{ $g->nama_guru }}</option>
                    @endforeach
                </select>
                <p class="label whitespace-normal">Tahan Ctrl (atau Cmd) untuk memilih beberapa guru.</p>
            </x-field>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="btn btn-primary btn-sm"><span class="icon-[lucide--save] size-4"></span> Simpan</button>
            </div>
        </x-card>
    </form>
    @endif
</div>
@endsection
