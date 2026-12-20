@props(['judul' => null, 'keterangan' => null, 'padding' => true])
{{--
    Kotak isi halaman.
    <x-card judul="Data Guru">
        <x-slot:aksi><a class="btn btn-primary btn-sm">Tambah</a></x-slot:aksi>
        ...
    </x-card>
--}}
<section {{ $attributes->class(['card border border-base-300 bg-base-100']) }}>
    @if ($judul || isset($aksi))
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-base-300 px-6 py-4">
        <div>
            @if ($judul)
            <h2 class="font-semibold">{{ $judul }}</h2>
            @endif
            @if ($keterangan)
            <p class="text-sm text-base-content/60">{{ $keterangan }}</p>
            @endif
        </div>
        @isset($aksi)
        <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
        @endisset
    </div>
    @endif
    <div @class(['card-body' => $padding])>
        {{ $slot }}
    </div>
</section>
