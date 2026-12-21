@extends('layout.master')
@section('title', 'Siakad | Tabungan')
@section('content')
<x-page-header judul="Tabungan" icon="icon-[lucide--piggy-bank]" :breadcrumb="['Tabungan']"
    keterangan="Saldo dan riwayat tabunganmu. Setoran dan penarikan dicatat oleh bendahara sekolah." />

<div class="max-w-3xl">
    @include('tabungan._keluarga')
</div>
@endsection
