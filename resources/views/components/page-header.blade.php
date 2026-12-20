@props(['judul', 'icon' => 'icon-[lucide--layout-dashboard]', 'breadcrumb' => [], 'keterangan' => null])
{{--
    Judul halaman dengan ikon, breadcrumb di atasnya, dan isi lain (misalnya
    tombol) di kanan.
    <x-page-header judul="Guru" icon="icon-[lucide--contact-round]" :breadcrumb="['Guru']">
        <a class="btn btn-primary" ...>Tambah</a>
    </x-page-header>
    icon ditulis sebagai kelas lengkap supaya Tailwind menemukannya saat build.
--}}
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="flex items-center gap-4">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-primary/10 text-primary">
            <span class="{{ $icon }} size-6"></span>
        </span>
        <div>
            @if ($breadcrumb)
            <div class="breadcrumbs p-0 text-xs text-base-content/50">
                <ul>
                    @foreach ($breadcrumb as $item)
                    <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
            <h1 class="text-2xl font-bold tracking-tight">{{ $judul }}</h1>
            @if ($keterangan)
            <p class="text-sm text-base-content/60">{{ $keterangan }}</p>
            @endif
        </div>
    </div>
    @if ($slot->isNotEmpty())
    <div class="flex flex-wrap items-center gap-2">
        {{ $slot }}
    </div>
    @endif
</div>
