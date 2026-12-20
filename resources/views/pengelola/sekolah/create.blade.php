@extends('pengelola.layout')
@section('title', 'Tambah sekolah')
@section('content')
<x-page-header judul="Tambah sekolah" icon="icon-[lucide--school]" :breadcrumb="['Pengelola', 'Sekolah', 'Tambah']" />

@include('pengelola._pesan')

<form action="{{ route('pengelola.sekolah.store') }}" method="post" class="grid max-w-3xl gap-6">
    @csrf
    <x-card judul="Sekolah" keterangan="Identitas lain (NPSN, alamat, kop dan kepala sekolah) diisi admin sekolah di menu Identitas Sekolah.">
        <div class="grid gap-x-6 md:grid-cols-2">
            <x-input label="Nama sekolah" name="nama" :value="old('nama')" placeholder="SMP Negeri 1 Kandat" penuh />
            <x-input label="Slug (subdomain)" name="slug" :value="old('slug')" placeholder="smpn1kandat"
                :bantuan="config('siakad.domain') ? 'Sekolah dibuka di slug.'.config('siakad.domain').'. Huruf kecil, angka dan tanda minus.' : 'Huruf kecil, angka dan tanda minus.'" />
            <x-select label="Jenjang" name="jenjang">
                @foreach (\App\Models\Sekolah::JENJANG as $kode => $nama)
                <option value="{{ $kode }}" @selected(old('jenjang') === $kode)>{{ $nama }}</option>
                @endforeach
            </x-select>
            <x-select label="Naungan" name="naungan">
                @foreach (\App\Models\Sekolah::NAUNGAN as $kode => $nama)
                <option value="{{ $kode }}" @selected(old('naungan') === $kode)>{{ $nama }}</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    <x-card judul="Admin pertama" keterangan="Password dibuat acak dan ditampilkan sekali setelah sekolah dibuat.">
        <div class="grid gap-x-6 md:grid-cols-2">
            <x-input label="Nama admin" name="admin_nama" :value="old('admin_nama')" />
            <x-input label="Email login admin" name="admin_email" type="email" :value="old('admin_email')" />
        </div>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('pengelola.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Buat sekolah</button>
        </div>
    </x-card>
</form>
@endsection
