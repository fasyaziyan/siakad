{{-- Agenda terdekat ($agenda). --}}
@if ($agenda->isEmpty())
<p class="px-6 py-6 text-center text-sm text-base-content/60">Belum ada agenda.</p>
@else
<ul class="divide-y divide-base-300">
    @foreach ($agenda as $a)
    <li>
        <a href="{{ route($rutePengumuman ?? 'pengumuman.baca', $a) }}" class="flex items-center gap-4 px-6 py-3 hover:bg-base-200/50">
            <span class="grid w-12 shrink-0 place-items-center rounded-xl bg-primary/10 py-1 text-primary">
                <span class="text-lg font-bold leading-none">{{ $a->tanggal_kegiatan->day }}</span>
                <span class="text-[0.65rem] uppercase">{{ ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][$a->tanggal_kegiatan->month - 1] }}</span>
            </span>
            <span class="font-medium">{{ $a->judul }}</span>
        </a>
    </li>
    @endforeach
</ul>
@endif
