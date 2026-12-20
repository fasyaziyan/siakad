@extends('layout.master')
@section('title', 'Siakad | Rapot')
@section('content')
<x-page-header judul="Detail Rapot" icon="icon-[lucide--file-text]" :breadcrumb="['Rapot', 'Detail']">
    <a href="{{ route('siswa.index_rapot') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
    <a href="{{ route('siswa.rapot_cetak', $id_kuri) }}" class="btn btn-primary">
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
