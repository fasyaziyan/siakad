@extends('layout.master')
@section('title', 'Siakad | Pengaturan')
@section('content')
<x-page-header judul="Pengaturan" icon="icon-[lucide--settings]" keterangan="Halaman yang jarang diubah setelah sekolah siap dipakai." />

<div class="max-w-6xl space-y-8">
    @foreach (\App\Support\MenuPengaturan::kelompok() as $judul => $menu)
    <section>
        <h2 class="mb-3 font-semibold">{{ $judul }}</h2>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($menu as [$label, $penjelasan, $route, $ikon])
            <a href="{{ route($route) }}" class="flex items-start gap-3 rounded-box border border-base-300 bg-base-100 p-4 transition-colors hover:border-primary">
                <span class="{{ $ikon }} mt-0.5 size-5 shrink-0 text-primary"></span>
                <span>
                    <span class="block font-medium">{{ $label }}</span>
                    <span class="block text-sm text-base-content/60">{{ $penjelasan }}</span>
                </span>
            </a>
            @endforeach
        </div>
    </section>
    @endforeach
</div>
@endsection
