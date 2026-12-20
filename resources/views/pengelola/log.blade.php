@extends('pengelola.layout')
@section('title', 'Log')
@section('content')
<x-page-header judul="Log pengelola" icon="icon-[lucide--scroll-text]" :breadcrumb="['Pengelola', 'Log']"
    keterangan="Semua tindakan di halaman pengelola, termasuk masuk sebagai admin sekolah." />

<x-card :padding="false">
    @include('pengelola._log', ['log' => $log, 'denganSekolah' => true])
</x-card>
<div class="mt-4">{{ $log->links() }}</div>
@endsection
