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
            <label class="flex items-start gap-3">
                <input type="checkbox" class="toggle toggle-primary mt-0.5" name="modul[{{ $kunci }}]" value="1" @checked($modul->pakai($kunci))>
                <span>
                    <span class="font-medium">{{ $judul }}</span>
                    <span class="block text-sm text-base-content/60">{{ \App\Support\ModulSekolah::KETERANGAN[$kunci] }}</span>
                    @if ($kunci === 'presensi')
                    <span class="mt-1 block text-sm text-warning">Sebaiknya dinyalakan di awal semester. Begitu presensi satu kelas mulai diisi, angka sakit, izin dan alpa yang sudah diketik wali di semester ini diganti hitungan presensi.</span>
                    @endif
                </span>
            </label>
            @endforeach
        </div>
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
