@extends('layout.master')
@section('title', 'Siakad | Modul Sekolah')
@section('content')
<x-page-header judul="Modul Sekolah" icon="icon-[lucide--blocks]" :breadcrumb="['Pengaturan', 'Modul']"
    keterangan="Nyalakan fitur tambahan yang dipakai sekolah ini. Mematikan modul tidak menghapus datanya." />

@include('layout._pesan')

<form action="{{ route('modul.update') }}" method="post">
    @csrf
    <x-card judul="Modul" class="max-w-3xl">
        <div class="grid gap-5">
            @foreach (\App\Support\ModulSekolah::MODUL as $kunci => $judul)
            @php($termasuk = \App\Support\Paket::termasuk($kunci, $sekolah))
            <label class="flex items-start gap-3">
                <input type="checkbox" class="toggle toggle-primary mt-0.5" name="modul[{{ $kunci }}]" value="1" @checked($modul->pakai($kunci)) @disabled(! $termasuk)>
                <span>
                    <span class="font-medium">{{ $judul }}</span>
                    @unless ($termasuk)
                    <span class="badge badge-soft badge-sm">Tidak termasuk paket {{ \App\Support\Paket::nama($sekolah->paket) }}</span>
                    @endunless
                    <span class="block text-sm text-base-content/60">{{ \App\Support\ModulSekolah::KETERANGAN[$kunci] }}</span>
                    @if ($kunci === 'presensi')
                    <span class="mt-1 block text-sm text-warning">Sebaiknya dinyalakan di awal semester. Begitu presensi satu kelas mulai diisi, angka sakit, izin dan alpa yang sudah diketik wali di semester ini diganti hitungan presensi.</span>
                    @endif
                    @if ($kunci === 'notifikasi')
                    <span class="mt-1 block text-sm text-base-content/60">Butuh modul Akun orang tua.
                        @if (\App\Support\PengirimPush::aktif())
                        Notifikasi HP aktif: orang tua menyalakannya sendiri di halaman Notifikasi.
                        @else
                        Notifikasi HP belum diaktifkan di server ini.
                        @endif
                        @if (config('siakad.notifikasi.email'))
                        Email aktif di server ini. Orang tua mengisi dan mengonfirmasi emailnya sendiri di halaman Notifikasi.
                        @else
                        Email belum diaktifkan di server ini.
                        @endif
                    </span>
                    @if ($modul->pakai('notifikasi') && isset($ringkasanNotifikasi))
                    <span class="mt-1 block text-sm text-base-content/60">Dari {{ $ringkasanNotifikasi['ortu'] }} orang tua aktif, {{ $ringkasanNotifikasi['hp'] }} menyalakan notifikasi HP dan {{ $ringkasanNotifikasi['email'] }} sudah mengonfirmasi email.@if ($ringkasanNotifikasi['gagal'] > 0) <span class="text-warning">{{ $ringkasanNotifikasi['gagal'] }} email gagal terkirim dalam 7 hari terakhir.</span>@endif</span>
                    @endif
                    @endif
                </span>
            </label>
            @endforeach
        </div>
        @if ($sekolah->paket === \App\Support\Paket::RAPOR)
        <p class="mt-6 text-sm text-base-content/60">Untuk memakai modul lain, hubungi pengelola siakad untuk pindah ke paket Lengkap.</p>
        @endif
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
