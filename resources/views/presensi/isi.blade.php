@extends('layout.master')
@section('title', 'Siakad | Isi Presensi')
@section('content')
@php
    $namaKelas = trim(($kelas->tingkat?->nama_tingkat ?? '').' - '.$kelas->nama_kelas, ' -');
@endphp
<x-page-header :judul="'Presensi '.$namaKelas" icon="icon-[lucide--calendar-check-2]" :breadcrumb="['Presensi Harian', $namaKelas]"
    :keterangan="\App\Models\PenerbitanRapor::tanggalIndonesia($tanggal).($kelas->kurikulum ? ' · '.$kelas->kurikulum->tahun_ajaran.' '.$kelas->kurikulum->semester : '')">
    <a href="{{ route('presensi.index', ['tanggal' => $tanggal->toDateString()]) }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>

@include('layout._pesan')

<form method="get" action="{{ route('presensi.isi', $kelas) }}" class="mb-6 flex flex-wrap items-center gap-2">
    <a href="{{ route('presensi.isi', [$kelas, 'tanggal' => $tanggal->subDay()->toDateString()]) }}" class="btn btn-ghost btn-sm btn-square" aria-label="Hari sebelumnya">
        <span class="icon-[lucide--chevron-left] size-4"></span>
    </a>
    <input type="date" name="tanggal" class="input input-sm w-44" value="{{ $tanggal->toDateString() }}" max="{{ \App\Support\WaktuSekolah::hariIni()->toDateString() }}"
        aria-label="Tanggal" onchange="this.form.submit()">
    @if ($tanggal->lessThan(\App\Support\WaktuSekolah::hariIni()))
    <a href="{{ route('presensi.isi', [$kelas, 'tanggal' => $tanggal->addDay()->toDateString()]) }}" class="btn btn-ghost btn-sm btn-square" aria-label="Hari berikutnya">
        <span class="icon-[lucide--chevron-right] size-4"></span>
    </a>
    @endif
    <a href="{{ route('presensi.rekap', [$kelas, 'bulan' => $tanggal->format('Y-m')]) }}" class="btn btn-ghost btn-sm ml-auto">
        <span class="icon-[lucide--table] size-4"></span> Rekap bulan ini
    </a>
</form>

@if ($larangan)
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--calendar-x] size-5"></span>
    <span>{{ $larangan }}</span>
</div>
@endif

@php
    $sudahDiisi = $daftar->contains(fn ($b) => $b->presensi !== null);
@endphp
<form action="{{ route('presensi.simpan', $kelas) }}" method="post">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
    <x-card :judul="$daftar->count().' siswa'" :keterangan="$sudahDiisi ? 'Sudah diisi. Ubah yang perlu, lalu simpan lagi.' : 'Belum diisi. Semua siswa awalnya hadir.'" :padding="false">
        <ul class="divide-y divide-base-300">
            @forelse ($daftar as $b)
            @php
                $id = (string) $b->siswa->id_siswa;
                $kunci = $b->terkunci || $b->semesterLain || $larangan;
                $status = old('status.'.$id, $b->presensi?->status ?? 'H');
            @endphp
            <li @class(['flex flex-wrap items-center gap-3 px-4 py-3 sm:px-6', 'bg-base-200/50' => $kunci])>
                <div class="min-w-40 flex-1">
                    <div class="font-medium">{{ $b->siswa->nama }}</div>
                    <div class="text-xs text-base-content/50">
                        NISN {{ $b->siswa->nisn }}
                        @if ($b->terkunci) · rapot dikunci @endif
                        @if ($b->semesterLain) · tercatat di semester lain @endif
                    </div>
                </div>
                @if ($kunci)
                <span class="badge badge-ghost">{{ $b->presensi?->namaStatus() ?? 'Belum diisi' }}</span>
                @else
                <div class="join" role="radiogroup" aria-label="Presensi {{ $b->siswa->nama }}">
                    @foreach (\App\Models\Presensi::STATUS as $kode => $nama)
                    <input type="radio" name="status[{{ $id }}]" value="{{ $kode }}" aria-label="{{ $nama }}" title="{{ $nama }}"
                        @class(['join-item btn btn-sm',
                            'checked:btn-success' => $kode === 'H',
                            'checked:btn-info' => $kode === 'S',
                            'checked:btn-warning' => $kode === 'I',
                            'checked:btn-error' => $kode === 'A'])
                        @checked($status === $kode)>
                    @endforeach
                </div>
                <input type="text" class="input input-sm w-full sm:w-56" name="keterangan[{{ $id }}]" maxlength="200"
                    value="{{ old('keterangan.'.$id, $b->presensi?->keterangan) }}" placeholder="Keterangan (opsional)" aria-label="Keterangan {{ $b->siswa->nama }}">
                @endif
            </li>
            @empty
            <li class="px-6 py-10 text-center text-base-content/60">Belum ada siswa aktif di kelas ini.</li>
            @endforelse
        </ul>
        @if (! $larangan && $daftar->isNotEmpty())
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-base-300 p-4">
            <button type="submit" class="btn btn-primary"><span class="icon-[lucide--save] size-4"></span> Simpan presensi</button>
        </div>
        @endif
    </x-card>
</form>

@if (! $larangan && $sudahDiisi)
<form action="{{ route('presensi.hapus', $kelas) }}" method="post" class="mt-4 flex justify-end"
    onsubmit="return confirm('Hapus presensi kelas ini di tanggal ini? Misalnya karena hari libur yang terisi.')">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
    <button type="submit" class="btn btn-ghost btn-sm text-error"><span class="icon-[lucide--trash-2] size-4"></span> Hapus presensi tanggal ini</button>
</form>
@endif
@endsection
