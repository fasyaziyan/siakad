@extends('pengelola.layout')
@section('title', 'Ubah '.$sekolah->nama)
@section('content')
<x-page-header :judul="'Ubah '.$sekolah->nama" icon="icon-[lucide--school]" :breadcrumb="['Pengelola', 'Sekolah', 'Ubah']" />

@include('pengelola._pesan')

<form action="{{ route('pengelola.sekolah.update', $sekolah) }}" method="post" class="grid max-w-3xl gap-6">
    @csrf
    @method('PUT')
    <x-card judul="Sekolah dan alamatnya" keterangan="Mengganti slug atau domain mengganti alamat yang dipakai sekolah. Kabari sekolahnya dulu.">
        <div class="grid gap-x-6 md:grid-cols-2">
            <x-input label="Nama sekolah" name="nama" :value="old('nama', $sekolah->nama)" penuh />
            <x-input label="Slug (subdomain)" name="slug" :value="old('slug', $sekolah->slug)"
                :bantuan="config('siakad.domain') ? 'Dibuka di slug.'.config('siakad.domain').'.' : null" />
            <x-input label="Domain sendiri" name="domain" :value="old('domain', $sekolah->domain)" placeholder="siakad.sekolahku.sch.id"
                bantuan="Kosongkan kalau sekolah memakai subdomain. DNS domain ini harus mengarah ke server siakad." />
            <x-select label="Jenjang" name="jenjang">
                @foreach (\App\Models\Sekolah::JENJANG as $kode => $nama)
                <option value="{{ $kode }}" @selected(old('jenjang', $sekolah->jenjang) === $kode)>{{ $nama }}</option>
                @endforeach
            </x-select>
            <x-select label="Naungan" name="naungan">
                @foreach (\App\Models\Sekolah::NAUNGAN as $kode => $nama)
                <option value="{{ $kode }}" @selected(old('naungan', $sekolah->naungan) === $kode)>{{ $nama }}</option>
                @endforeach
            </x-select>
        </div>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('pengelola.sekolah.show', $sekolah) }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
