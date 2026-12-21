@extends('layout.master')
@section('title', 'Siakad | Tagihan')
@section('content')
<x-page-header judul="Tagihan" icon="icon-[lucide--wallet]" :breadcrumb="['Tagihan']"
    keterangan="Tagihan sekolah dan pembayaranmu. Pembayaran dicatat oleh bendahara sekolah." />

<div class="grid gap-6 xl:grid-cols-2">
    @include('keuangan._keluarga')
</div>
@endsection
