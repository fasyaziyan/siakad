@extends('layout.master')
@section('title', 'Siakad | Pindah Kelas')
@section('content')
<x-page-header judul="Pindah Kelas" icon="icon-[lucide--arrow-right-left]" :breadcrumb="['Siswa & kelas', 'Siswa', 'Pindah Kelas']" />
@include('layout._pesan')
<x-card class="max-w-2xl">
    <p><b>{{ $siswa->nama }}</b> ({{ $siswa->nisn }}), sekarang di kelas
        {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }},
        semester {{ $siswa->kelas?->kurikulum?->tahun_ajaran }} {{ $siswa->kelas?->kurikulum?->semester }}.</p>
    <p class="text-sm text-base-content/70">Pindah kelas di sini hanya ke kelas lain di semester yang sama. Untuk naik kelas di akhir tahun ajaran, buka <a class="link link-primary" href="{{ route('semester.index') }}">Akhir Semester</a>.</p>
    @if ($nilai_terisi > 0)
    <div role="alert" class="alert alert-warning alert-soft mt-2">
        <span class="icon-[lucide--triangle-alert] size-5"></span>
        <span>Siswa ini sudah punya {{ $nilai_terisi }} nilai di kelasnya sekarang. Nilai itu tetap tersimpan, tapi rapot semester ini akan memakai mapel kelas yang baru.</span>
    </div>
    @endif
    @if ($kelas->isEmpty())
    <p class="mt-2 text-error">Tidak ada kelas lain di semester ini.</p>
    @else
    <form action="{{ route('siswa.simpan_pindah', $siswa->id_siswa) }}" method="post" class="mt-2">
        @csrf
        <x-select label="Pindah ke kelas" name="id_kelas">
            @foreach ($kelas as $item)
            <option value="{{ $item->id_kelas }}">{{ $item->tingkat?->nama_tingkat }} - {{ $item->nama_kelas }}</option>
            @endforeach
        </x-select>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('siswa.edit', $siswa->id_siswa) }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Pindahkan</button>
        </div>
    </form>
    @endif
</x-card>
@endsection
