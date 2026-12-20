@extends('layout.master')
@section('title', 'Siakad | Profile Siswa')
@section('content')
<x-page-header judul="Profil Siswa" icon="icon-[lucide--user-round]" :breadcrumb="['Wali kelas', 'Profil Siswa']">
    <a href="{{ route('wali.index_rapot') }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kembali</a>
</x-page-header>
<x-profil :nama="$siswa->nama" :keterangan="'NISN ' . $siswa->nisn"
    :foto="$siswa->foto && basename($siswa->foto) !== 'default.png' ? asset('img/siswa/' . $siswa->foto) : null"
    :data="[
        'NISN' => $siswa->nisn,
        'NIS' => $siswa->nis,
        'Nama Lengkap' => $siswa->nama,
        'Jenis Kelamin' => $siswa->jenis_kelamin,
        'Tempat & Tanggal Lahir' => trim($siswa->tempat_lahir . ', ' . $siswa->tanggal_lahir, ', '),
        'Alamat' => $siswa->alamat,
        'Agama' => $siswa->agama,
        'Nama Ayah' => $siswa->nama_ayah,
        'Nama Ibu' => $siswa->nama_ibu,
        'HP Orang Tua/Wali' => $siswa->telepon_ortu,
        'Tanggal Masuk' => $siswa->tanggal_masuk?->translatedFormat('j F Y'),
        'Telepon' => $siswa->telepon,
        'Email' => $siswa->email,
    ]" />
@endsection
