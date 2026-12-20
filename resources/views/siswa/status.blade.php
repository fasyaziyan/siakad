@extends('layout.master')
@section('title', 'Siakad | Lulus atau Keluar')
@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi mdi-school"></i>
        </span> Lulus atau Keluar
    </h3>
</div>
@include('layout._pesan')
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            @if ($siswa->isAktif())
            <p><b>{{ $siswa->nama }}</b> ({{ $siswa->nisn }}), sekarang di kelas
                {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }},
                semester {{ $siswa->kelas?->kurikulum?->tahun_ajaran }} {{ $siswa->kelas?->kurikulum?->semester }}.</p>
            <p>Siswa yang lulus atau keluar tidak muncul lagi di daftar kelas, input nilai, kenaikan kelas dan tutup semester,
                dan tidak bisa login lagi. Rapotnya tetap bisa dibuka dan dicetak oleh admin dan wali kelas terakhirnya.</p>
            @if ($isi['nilai_terisi'] > 0 || $isi['ada_catatan'])
            <div class="alert alert-warning" role="alert">
                <i class="mdi mdi-alert"></i> Rapot semester ini sudah ada isinya
                ({{ $isi['nilai_terisi'] }} nilai{{ $isi['ada_catatan'] ? ', catatan wali atau absensi' : '' }}).
                Rapot itu akan dikunci, jadi nilai yang belum diisi tidak bisa ditambah lagi oleh guru.
                Kalau siswa masih menyelesaikan semester ini, tunggu sampai rapotnya lengkap atau sampai Tutup semester.
            </div>
            @else
            <p class="text-muted">Rapot semester ini masih kosong, jadi semester ini tidak dicatat di riwayat rapotnya.
                Rapot semester sebelumnya tetap ada.</p>
            @endif
            <form action="{{ route('siswa.simpan_status', $siswa->nisn) }}" method="post">
                @csrf
                <div class="form-group">
                    <label>Status</label>
                    <select class="form-control" name="status">
                        <option value="lulus" @selected(old('status') === 'lulus')>Lulus</option>
                        <option value="keluar" @selected(old('status') === 'keluar')>Keluar (pindah sekolah atau berhenti)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal</label>
                    <input type="date" class="form-control" name="tanggal_keluar" value="{{ old('tanggal_keluar', now('Asia/Jakarta')->format('Y-m-d')) }}">
                </div>
                <div class="form-group">
                    <label>Keterangan <small class="text-muted">(wajib untuk keluar, misalnya sekolah tujuan atau alasannya)</small></label>
                    <input type="text" class="form-control" name="keterangan_keluar" maxlength="255" value="{{ old('keterangan_keluar') }}">
                </div>
                <a href="{{ route('siswa.edit', $siswa->nisn) }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-gradient-primary float-right">Simpan</button>
            </form>
            @else
            <p><b>{{ $siswa->nama }}</b> ({{ $siswa->nisn }}) tercatat <b>{{ strtolower($siswa->namaStatus()) }}</b>
                pada {{ $siswa->tanggal_keluar?->format('d-m-Y') ?? '-' }}, dari kelas
                {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }}.</p>
            @if ($siswa->keterangan_keluar)
            <p>Keterangan: {{ $siswa->keterangan_keluar }}</p>
            @endif
            <p><a href="{{ route('nilai.showadmin', $siswa->nisn) }}">Buka rapotnya</a></p>
            <hr>
            <p>Kalau ini salah catat, siswa bisa diaktifkan lagi di kelas
                {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }}, semester
                {{ $siswa->kelas?->kurikulum?->tahun_ajaran }} {{ $siswa->kelas?->kurikulum?->semester }}.
                Rapot yang sudah dikunci tetap dikunci; buka kuncinya dari halaman rapot kalau perlu dikoreksi.</p>
            <form action="{{ route('siswa.aktifkan', $siswa->nisn) }}" method="post">
                @csrf
                <a href="{{ route('siswa.index') }}" class="btn btn-light">Kembali</a>
                <button type="submit" class="btn btn-outline-danger float-right">Aktifkan lagi</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
