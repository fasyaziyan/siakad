@extends('layout.master')
@section('title', 'Siakad | Identitas Sekolah')
@section('content')
<x-page-header judul="Identitas Sekolah" icon="icon-[lucide--building-2]" :breadcrumb="['Pengaturan', 'Identitas Sekolah']" />

@include('layout._pesan')

<form action="{{ route('sekolah.update') }}" method="post">
    @csrf
    <div class="grid max-w-4xl gap-6">
        <x-card judul="Sekolah" keterangan="Nama sekolah tampil di menu, halaman login dan cetakan.">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-input label="Nama Sekolah" name="nama" :value="old('nama', $sekolah->nama)" penuh />
                <x-input label="NPSN" name="npsn" :value="old('npsn', $sekolah->npsn)" inputmode="numeric" />
                <x-input label="Email Sekolah" name="email" type="email" :value="old('email', $sekolah->email)" />
                <x-select label="Jenjang" name="jenjang">
                    @foreach (\App\Models\Sekolah::JENJANG as $kode => $nama)
                    <option value="{{ $kode }}" @selected(old('jenjang', $sekolah->jenjang) === $kode)>{{ $nama }}</option>
                    @endforeach
                </x-select>
                <x-select label="Naungan" name="naungan" bantuan="Madrasah memakai jabatan Kepala Madrasah di rapor.">
                    @foreach (\App\Models\Sekolah::NAUNGAN as $kode => $nama)
                    <option value="{{ $kode }}" @selected(old('naungan', $sekolah->naungan) === $kode)>{{ $nama }}</option>
                    @endforeach
                </x-select>
                <x-select label="Zona Waktu" name="zona_waktu" bantuan="Menentukan tanggal hari ini untuk presensi, pengumuman dan jadwal input nilai.">
                    @foreach (\App\Models\Sekolah::ZONA_WAKTU as $kode => $nama)
                    <option value="{{ $kode }}" @selected(old('zona_waktu', $sekolah->zona_waktu ?: 'Asia/Jakarta') === $kode)>{{ $nama }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-card>

        <x-card judul="Kop rapor" keterangan="Baris di atas nama sekolah pada rapor. Kosongkan yang tidak dipakai.">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-input label="Instansi Induk" name="instansi_induk" :value="old('instansi_induk', $sekolah->instansi_induk)" placeholder="KEMENTERIAN AGAMA" />
                <x-input label="Yayasan" name="yayasan" :value="old('yayasan', $sekolah->yayasan)" />
                <x-input label="Alamat" name="alamat" :value="old('alamat', $sekolah->alamat)" penuh />
                <x-input label="Telepon" name="telepon" :value="old('telepon', $sekolah->telepon)" />
            </div>
        </x-card>

        <x-card judul="Penanda tangan rapor">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-input :label="$sekolah->jabatanKepala()" name="kepala_sekolah" :value="old('kepala_sekolah', $sekolah->kepala_sekolah)" bantuan="Lengkap dengan gelar, seperti di rapor." />
                <x-input :label="'NIP '.$sekolah->jabatanKepala()" name="nip_kepala_sekolah" :value="old('nip_kepala_sekolah', $sekolah->nip_kepala_sekolah)" bantuan="Kosongkan kalau tidak ada; baris NIP tidak dicetak." />
            </div>
            <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </x-card>
    </div>
</form>

<form action="{{ route('sekolah.tampilan') }}" method="post" enctype="multipart/form-data" class="mt-6 max-w-4xl">
    @csrf
    <x-card judul="Logo dan warna" keterangan="Logo tampil di menu, halaman login, rapor dan kuitansi. Warna dipakai untuk tombol, menu dan halaman login.">
        <div class="flex flex-wrap items-start gap-6">
            <img src="{{ $sekolah->logo() }}" alt="Logo saat ini" class="size-20 rounded-box border border-base-300 object-contain p-2">
            <div class="min-w-64 flex-1">
                <x-input label="Logo sekolah" name="logo" type="file" accept="image/png,image/jpeg,image/webp" bantuan="PNG, JPG atau WebP, paling besar 2 MB. PNG dengan latar transparan paling rapi." />
                @if ($tampilan->pathLogo())
                <label class="label mt-1 cursor-pointer gap-2 text-sm">
                    <input type="checkbox" name="hapus_logo" value="1" class="checkbox checkbox-sm">
                    Hapus logo yang sekarang
                </label>
                @endif
            </div>
        </div>
        <x-field label="Warna sekolah" name="warna">
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Support\TampilanSekolah::WARNA as $kode => $warna)
                <label class="flex cursor-pointer items-center gap-2 rounded-field border border-base-300 px-3 py-2 text-sm has-checked:border-base-content has-checked:font-semibold">
                    <input type="radio" name="warna" value="{{ $kode }}" class="radio radio-sm" @checked(old('warna', $tampilan->warna()) === $kode)>
                    <span class="size-5 rounded-full" style="background: {{ $warna['utama'] }}"></span>
                    {{ $warna['nama'] }}
                </label>
                @endforeach
            </div>
        </x-field>
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">Simpan logo dan warna</button>
        </div>
    </x-card>
</form>
@endsection
