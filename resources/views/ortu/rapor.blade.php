@extends('layout.master')
@section('title', 'Siakad | Rapor')
@section('content')
<x-page-header judul="Rapor" icon="icon-[lucide--file-text]" :breadcrumb="['Anak', $siswa->nama, 'Rapor']">
    <a href="{{ route('ortu.anak', $siswa) }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
    <a href="{{ route('ortu.cetak', [$siswa, $id_kuri]) }}" class="btn btn-primary">
        <span class="icon-[lucide--printer] size-4"></span> Cetak
    </a>
</x-page-header>
@include('rapot._identitas')
<x-card judul="Nilai">
    @include('rapot._tabel_nilai')
    @include('rapot._kokurikuler')
    @include('rapot._ekskul')
    @include('rapot._catatan', ['bisa_ubah' => false])
</x-card>
@endsection
