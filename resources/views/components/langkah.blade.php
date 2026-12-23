@props(['nomor', 'judul', 'selesai' => false, 'terbuka' => true, 'keterangan' => null])
{{--
    Satu langkah berurutan. Langkah selesai diberi tanda centang, langkah yang
    sedang dikerjakan bergaris tepi hijau, langkah yang belum terbuka redup dan
    isinya tidak ditampilkan.
    <x-langkah nomor="1" judul="..." :selesai="..." :terbuka="...">
        <x-slot:aksi>tombol di kanan judul</x-slot:aksi>
        isi
    </x-langkah>
--}}
<li @class(['card border bg-base-100', 'border-primary' => $terbuka && ! $selesai, 'border-base-300' => ! $terbuka || $selesai])>
    <div class="card-body gap-4 p-5">
        <div class="flex flex-wrap items-start gap-4">
            @if ($selesai)
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-success/15 text-success" role="img" aria-label="Selesai">
                <span class="icon-[lucide--check] size-5"></span>
            </span>
            @else
            <span @class(['grid size-9 shrink-0 place-items-center rounded-full font-semibold', 'bg-primary text-primary-content' => $terbuka, 'bg-base-200 text-base-content/60' => ! $terbuka])>{{ $nomor }}</span>
            @endif
            <div @class(['min-w-48 flex-1', 'text-base-content/60' => ! $terbuka])>
                <h2 class="font-semibold">{{ $judul }}</h2>
                @if ($keterangan)
                <p class="text-sm text-base-content/60">{{ $keterangan }}</p>
                @endif
            </div>
            @if ($terbuka && isset($aksi))
            <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
            @endif
        </div>
        @if ($terbuka && trim($slot) !== '')
        <div>{{ $slot }}</div>
        @endif
    </div>
</li>
