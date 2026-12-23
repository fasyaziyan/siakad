@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Detail Rapot Siswa" icon="icon-[lucide--file-text]" :breadcrumb="['Nilai & rapor', 'Rapor Siswa', 'Detail']">
    <a href="{{ route('nilai.show2') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>
@include('layout._pesan')
@include('rapot._pilih_semester', ['rute' => 'nilai.showadmin'])
@if ($riwayat?->exists)
<x-card class="mb-6">
    @if ($rapot_terkunci)
    <div class="flex items-start gap-3">
        <span class="icon-[lucide--lock] mt-0.5 size-5 text-warning"></span>
        <p>Rapot ini dikunci {{ $riwayat->dikunci_at?->timezone(\App\Support\WaktuSekolah::zona())->format('d-m-Y H:i') }}@if ($riwayat->dikunci_oleh) oleh {{ $riwayat->dikunci_oleh }}@endif. Nilai dan catatan tidak bisa diubah.</p>
    </div>
    <form action="{{ route('nilai.buka', ['siswa' => $siswa->id_siswa, 'kuri' => $id_kuri]) }}" method="post" class="mt-3 join w-full">
        @csrf
        <input type="text" class="input join-item w-full" name="alasan" maxlength="255" placeholder="Alasan buka kunci, misalnya salah input nilai Matematika" autocomplete="off">
        <button type="submit" class="btn btn-error btn-outline join-item">Buka kunci</button>
    </form>
    @elseif ($rapot_dibuka)
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="icon-[lucide--lock-open] mt-0.5 size-5 text-info"></span>
            <p>Kunci rapot ini sedang dibuka untuk koreksi. Kunci lagi setelah selesai.</p>
        </div>
        <form action="{{ route('nilai.kunci', ['siswa' => $siswa->id_siswa, 'kuri' => $id_kuri]) }}" method="post">
            @csrf
            <button type="submit" class="btn btn-primary btn-outline">
                <span class="icon-[lucide--lock] size-4"></span> Kunci lagi
            </button>
        </form>
    </div>
    @else
    <div class="flex items-start gap-3">
        <span class="icon-[lucide--lock-open] mt-0.5 size-5 text-base-content/50"></span>
        <p>Rapot belum dikunci. Rapot dikunci saat semester ditutup di halaman Akhir Semester.</p>
    </div>
    @endif
    @if ($log_kunci->isNotEmpty())
    <ul class="mt-4 space-y-1 border-t border-base-300 pt-3 text-sm text-base-content/60">
        @foreach ($log_kunci as $log)
        <li>{{ $log->created_at?->timezone(\App\Support\WaktuSekolah::zona())->format('d-m-Y H:i') }}: {{ $log->aksi === 'buka' ? 'dibuka' : 'dikunci' }}@if ($log->oleh) oleh {{ $log->oleh }}@endif @if ($log->alasan)({{ $log->alasan }})@endif</li>
        @endforeach
    </ul>
    @endif
</x-card>
@endif
@include('rapot._identitas', ['hidden' => true])
<x-card judul="Nilai">
    @if ($boleh_koreksi)
    <form action="{{ route('nilai.koreksi', ['siswa' => $siswa->id_siswa, 'kuri' => $id_kuri]) }}" method="post">
    @csrf
    @endif
    @include('rapot._tabel_nilai', ['koreksi' => $boleh_koreksi])
    @include('rapot._kokurikuler')
    @include('rapot._ekskul')
    @include('rapot._catatan', ['bisa_ubah' => $boleh_koreksi])
    @if ($boleh_koreksi)
    <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
        <button type="submit" class="btn btn-primary">Simpan koreksi</button>
    </div>
    </form>
    @endif
</x-card>
@endsection
