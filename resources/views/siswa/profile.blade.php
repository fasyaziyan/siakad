@extends('layout.master')
@section('title', 'Siakad | Profile Siswa')
@section('content')
<x-page-header judul="Profil Siswa" icon="icon-[lucide--user-round]" />
<x-profil :nama="$siswa->nama" :keterangan="'NISN ' . $siswa->nisn"
    :foto="$siswa->foto && basename($siswa->foto) !== 'default.png' ? asset('img/siswa/' . $siswa->foto) : null"
    :data="[
        'NISN' => $siswa->nisn,
        'Nama Lengkap' => $siswa->nama,
        'Jenis Kelamin' => $siswa->jenis_kelamin,
        'Tempat & Tanggal Lahir' => trim($siswa->tempat_lahir . ', ' . $siswa->tanggal_lahir, ', '),
        'Alamat' => $siswa->alamat,
        'Agama' => $siswa->agama,
        'Nama Ayah' => $siswa->nama_ayah,
        'Nama Ibu' => $siswa->nama_ibu,
        'Telepon' => $siswa->telepon,
        'Email' => $siswa->email,
    ]" />
@endsection
