@props(['nama', 'keterangan' => null, 'foto' => null, 'data' => []])
{{--
    Halaman profil (guru, siswa): foto dan nama di atas, lalu daftar data.
    $data berisi label => nilai. Slot berisi tombol di kartu atas.
--}}
<div class="overflow-hidden rounded-box border border-base-300 bg-base-100">
    <div class="relative flex flex-wrap items-center gap-5 bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-500 p-6 text-white sm:p-8">
        <div class="avatar @if (! $foto) avatar-placeholder @endif">
            <div class="size-24 rounded-full bg-white/20 ring-4 ring-white/60">
                @if ($foto)
                <img src="{{ $foto }}" alt="{{ $nama }}">
                @else
                <span class="icon-[lucide--user-round] size-12 text-white/80"></span>
                @endif
            </div>
        </div>
        <div class="flex-1">
            <h2 class="text-2xl font-bold">{{ $nama }}</h2>
            @if ($keterangan)
            <p class="text-emerald-50/90">{{ $keterangan }}</p>
            @endif
        </div>
        @if ($slot->isNotEmpty())
        <div class="relative z-10">{{ $slot }}</div>
        @endif
        <span class="icon-[lucide--graduation-cap] pointer-events-none absolute -right-6 -bottom-10 size-48 text-white/10"></span>
    </div>
    <dl class="grid gap-x-8 p-6 sm:grid-cols-2 sm:p-8">
        @foreach ($data as $label => $nilai)
        <div class="border-b border-base-200 py-3">
            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">{{ $label }}</dt>
            <dd class="mt-1 font-medium">{{ filled($nilai) ? $nilai : '-' }}</dd>
        </div>
        @endforeach
    </dl>
</div>
