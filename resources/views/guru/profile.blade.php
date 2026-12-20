@extends('layout.master')
@section('title', 'Siakad | Profile Guru')
@section('content')
<x-page-header judul="Profil Guru" icon="icon-[lucide--user-round]" />
<x-profil :nama="$guru->nama_guru" :keterangan="$guru->nip ? 'NIP '.$guru->nip : ($guru->nuptk ? 'NUPTK '.$guru->nuptk : $guru->email)"
    :foto="$guru->foto ? asset('img/guru/' . $guru->foto) : null"
    :data="[
        'NIP' => $guru->nip,
        'NUPTK' => $guru->nuptk,
        'Nama Lengkap' => $guru->nama_guru,
        'Jenis Kelamin' => $guru->jenis_kelamin,
        'Tempat Lahir' => $guru->tempat_lahir,
        'Tanggal Lahir' => $guru->tanggal_lahir,
        'Alamat' => $guru->alamat,
        'Telepon' => $guru->telepon,
        'Agama' => $guru->agama,
        'Pendidikan' => $guru->pendidikan,
        'Email' => $guru->email,
    ]">
    <a href="{{ route('guru.change_password') }}" class="btn btn-sm border-white/40 bg-white/15 text-white hover:bg-white/25">
        <span class="icon-[lucide--key-round] size-4"></span> Ganti password
    </a>
</x-profil>
@endsection
