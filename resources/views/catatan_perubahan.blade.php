@extends('layout.master')
@section('title', 'Siakad | Catatan Perubahan')
@section('content')
<x-page-header judul="Catatan Perubahan" icon="icon-[lucide--sparkles]" :breadcrumb="['Pengaturan', 'Catatan Perubahan']"
    keterangan="Yang baru di siakad. Versi yang sedang dipakai: {{ $versi }}." />

<x-card class="max-w-3xl">
    <div class="catatan-perubahan space-y-3 text-sm leading-relaxed [&_h2]:text-lg [&_h2]:font-bold [&_h2]:mt-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1 [&_strong]:font-semibold">
        {!! $isi !!}
    </div>
</x-card>
@endsection
