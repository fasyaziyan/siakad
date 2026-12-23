@extends('layout.master')
@section('title', 'Siakad | Penerbitan Rapor')
@section('content')
<x-page-header judul="Penerbitan Rapor" icon="icon-[lucide--send]" :breadcrumb="['Nilai & rapor', 'Akhir Semester', 'Penerbitan Rapor']"
    keterangan="Rapor satu kelas tampil ke siswa setelah diterbitkan, dengan tanggal rapor di atas tanda tangan.">
    <a href="{{ route('semester.index') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Akhir Semester
    </a>
</x-page-header>

@include('layout._pesan')

<x-card judul="Kelas" keterangan="Periksa kelengkapannya dulu. Penerbitan bisa dibatalkan kalau masih ada yang perlu diperbaiki.">
    <x-slot:aksi>
        <form method="get" action="{{ route('rapor_kelas.index') }}">
            <select name="kuri" class="select select-sm w-56" aria-label="Pilih semester" onchange="this.form.submit()">
                @foreach ($kurikulum as $k)
                <option value="{{ $k->id_kuri }}" @selected($k->id_kuri === $idKuri)>{{ $k->tahun_ajaran }} {{ $k->semester }}</option>
                @endforeach
            </select>
        </form>
    </x-slot:aksi>
    @if ($kelas->isEmpty())
    <p class="py-8 text-center text-base-content/50">Belum ada kelas di semester ini.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Wali kelas</th>
                    <th class="text-center">Lengkap</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kelas as $baris)
                @php
                    $k = $baris->kelas;
                    $p = $baris->terbit;
                @endphp
                <tr>
                    <td class="font-medium">{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}</td>
                    <td>{{ $k->guru?->nama_guru ?? '-' }}</td>
                    <td class="text-center">
                        <span @class(['badge badge-soft', 'badge-success' => $baris->siswa > 0 && $baris->lengkap === $baris->siswa, 'badge-warning' => $baris->lengkap < $baris->siswa])>
                            {{ $baris->lengkap }} / {{ $baris->siswa }} siswa
                        </span>
                    </td>
                    <td>
                        @if ($p)
                        <span class="badge badge-success badge-soft">Terbit</span>
                        <span class="text-sm text-base-content/60">{{ $p->tanggalRapor() ?? 'tanpa tanggal' }}</span>
                        @else
                        <span class="badge badge-ghost">Belum terbit</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <a href="{{ route('rapor_kelas.show', ['kelas' => $k->id_kelas, 'kuri' => $idKuri]) }}" class="btn btn-ghost btn-sm">
                                <span class="icon-[lucide--list-checks] size-4"></span> Kelengkapan
                            </a>
                            @if ($p)
                            <form method="post" action="{{ route('rapor_kelas.batalkan') }}" onsubmit="return confirm('Batalkan penerbitan? Siswa tidak bisa membuka rapor kelas ini lagi.')">
                                @csrf
                                <input type="hidden" name="id_kelas" value="{{ $k->id_kelas }}">
                                <input type="hidden" name="id_kuri" value="{{ $idKuri }}">
                                <button class="btn btn-outline border-base-300 btn-sm">Batalkan</button>
                            </form>
                            @else
                            <form method="post" action="{{ route('rapor_kelas.terbitkan') }}" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="id_kelas" value="{{ $k->id_kelas }}">
                                <input type="hidden" name="id_kuri" value="{{ $idKuri }}">
                                <input type="date" name="tanggal" class="input input-sm w-40" value="{{ \App\Support\WaktuSekolah::hariIni()->toDateString() }}" aria-label="Tanggal rapor {{ $k->nama_kelas }}" required>
                                <button class="btn btn-primary btn-sm">Terbitkan</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>
@endsection
