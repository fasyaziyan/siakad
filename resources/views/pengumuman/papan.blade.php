@extends('layout.master')
@section('title', 'Siakad | Pengumuman')
@section('content')
<x-page-header judul="Pengumuman" icon="icon-[lucide--megaphone]" :breadcrumb="['Pengumuman']" keterangan="Pengumuman dan agenda sekolah." />

<div class="grid gap-6 xl:grid-cols-3">
    <x-card judul="Pengumuman" :padding="false" class="xl:col-span-2">
        @include('pengumuman._daftar')
    </x-card>
    <x-card judul="Agenda" :padding="false">
        @include('pengumuman._agenda')
    </x-card>
</div>
@endsection
