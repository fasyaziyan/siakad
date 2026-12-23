@extends('layout.master')
@section('title', 'Siakad | Lulus atau Keluar')
@section('content')
<x-page-header judul="Lulus atau Keluar" icon="icon-[lucide--graduation-cap]" :breadcrumb="['Siswa & kelas', 'Siswa', 'Lulus atau Keluar']" />
@include('layout._pesan')
<x-card class="max-w-2xl">
    <div class="space-y-3">
    @if ($siswa->isAktif())
    <p><b>{{ $siswa->nama }}</b> ({{ $siswa->nisn }}), sekarang di kelas
        {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }},
        semester {{ $siswa->kelas?->kurikulum?->tahun_ajaran }} {{ $siswa->kelas?->kurikulum?->semester }}.</p>
    <p class="text-sm text-base-content/70">Siswa yang lulus atau keluar tidak muncul lagi di daftar kelas, input nilai, kenaikan kelas dan tutup semester,
        dan tidak bisa login lagi. Rapotnya tetap bisa dibuka dan dicetak oleh admin dan wali kelas terakhirnya.</p>
    @if ($isi['nilai_terisi'] > 0 || $isi['ada_catatan'])
    <div role="alert" class="alert alert-warning alert-soft items-start">
        <span class="icon-[lucide--triangle-alert] size-5"></span>
        <span>Rapot semester ini sudah ada isinya
        ({{ $isi['nilai_terisi'] }} nilai{{ $isi['ada_catatan'] ? ', catatan wali atau absensi' : '' }}).
        Rapot itu akan dikunci, jadi nilai yang belum diisi tidak bisa ditambah lagi oleh guru.
        Kalau siswa masih menyelesaikan semester ini, tunggu sampai rapotnya lengkap atau sampai Tutup semester.</span>
    </div>
    @else
    <p class="text-sm text-base-content/60">Rapot semester ini masih kosong, jadi semester ini tidak dicatat di riwayat rapotnya.
        Rapot semester sebelumnya tetap ada.</p>
    @endif
    <form action="{{ route('siswa.simpan_status', $siswa->id_siswa) }}" method="post">
        @csrf
        <x-select label="Status" name="status">
            <option value="lulus" @selected(old('status') === 'lulus')>Lulus</option>
            <option value="keluar" @selected(old('status') === 'keluar')>Keluar (pindah sekolah atau berhenti)</option>
        </x-select>
        <x-input label="Tanggal" name="tanggal_keluar" type="date" :value="old('tanggal_keluar', \App\Support\WaktuSekolah::hariIni()->format('Y-m-d'))" />
        <x-input label="Keterangan" name="keterangan_keluar" maxlength="255" :value="old('keterangan_keluar')"
            bantuan="Wajib untuk keluar, misalnya sekolah tujuan atau alasannya." />
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('siswa.edit', $siswa->id_siswa) }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
    @else
    <p><b>{{ $siswa->nama }}</b> ({{ $siswa->nisn }}) tercatat <b>{{ strtolower($siswa->namaStatus()) }}</b>
        pada {{ $siswa->tanggal_keluar?->format('d-m-Y') ?? '-' }}, dari kelas
        {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }}.</p>
    @if ($siswa->keterangan_keluar)
    <p>Keterangan: {{ $siswa->keterangan_keluar }}</p>
    @endif
    <p><a class="link link-primary" href="{{ route('nilai.showadmin', $siswa->id_siswa) }}">Buka rapotnya</a></p>
    <div class="divider my-2"></div>
    <p class="text-sm text-base-content/70">Kalau ini salah catat, siswa bisa diaktifkan lagi di kelas
        {{ $siswa->kelas?->tingkat?->nama_tingkat }} - {{ $siswa->kelas?->nama_kelas }}, semester
        {{ $siswa->kelas?->kurikulum?->tahun_ajaran }} {{ $siswa->kelas?->kurikulum?->semester }}.
        Rapot yang sudah dikunci tetap dikunci; buka kuncinya dari halaman rapot kalau perlu dikoreksi.</p>
    <form action="{{ route('siswa.aktifkan', $siswa->id_siswa) }}" method="post" class="flex justify-end gap-2 pt-2">
        @csrf
        <a href="{{ route('siswa.index') }}" class="btn btn-ghost">Kembali</a>
        <button type="submit" class="btn btn-error btn-outline">Aktifkan lagi</button>
    </form>
    @endif
    </div>
</x-card>
@endsection
