@extends('layout.master')
@section('title', 'Siakad | Pindah Kelas')
@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi mdi-swap-horizontal"></i>
        </span> Pindah Kelas
    </h3>
</div>
@include('layout._pesan')
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <p><b>{{ $siswa->nama }}</b> ({{ $siswa->nisn }}), sekarang di kelas
                {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }},
                semester {{ $siswa->kelas?->kurikulum?->tahun_ajaran }} {{ $siswa->kelas?->kurikulum?->semester }}.</p>
            <p>Pindah kelas di sini hanya ke kelas lain di semester yang sama. Untuk naik kelas di akhir tahun ajaran, pakai menu <a href="{{ route('semester.index') }}">Semester</a>.</p>
            @if ($nilai_terisi > 0)
            <div class="alert alert-warning" role="alert">
                <i class="mdi mdi-alert"></i> Siswa ini sudah punya {{ $nilai_terisi }} nilai di kelasnya sekarang. Nilai itu tetap tersimpan, tapi rapot semester ini akan memakai mapel kelas yang baru.
            </div>
            @endif
            @if ($kelas->isEmpty())
            <p class="text-danger">Tidak ada kelas lain di semester ini.</p>
            @else
            <form action="{{ route('siswa.simpan_pindah', $siswa->nisn) }}" method="post">
                @csrf
                <div class="form-group">
                    <label>Pindah ke kelas</label>
                    <select class="form-control" name="id_kelas">
                        @foreach ($kelas as $item)
                        <option value="{{ $item->id_kelas }}">{{ $item->tingkat?->nama_tingkat }} - {{ $item->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <a href="{{ route('siswa.edit', $siswa->nisn) }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-gradient-primary float-right">Pindahkan</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
