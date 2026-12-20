{{-- Daftar pengumuman untuk dibaca ($pengumuman), dipakai di papan dan dashboard. --}}
@if ($pengumuman->isEmpty())
<p class="px-6 py-8 text-center text-base-content/60">Belum ada pengumuman.</p>
@else
<ul class="divide-y divide-base-300">
    @foreach ($pengumuman as $p)
    <li>
        <a href="{{ route($rutePengumuman ?? 'pengumuman.baca', $p) }}" class="block px-6 py-4 hover:bg-base-200/50">
            <div class="flex flex-wrap items-center gap-2">
                @if ($p->penting)<span class="badge badge-warning badge-soft badge-sm">Penting</span>@endif
                <span class="font-medium">{{ $p->judul }}</span>
            </div>
            <div class="mt-1 line-clamp-2 text-sm text-base-content/70">{{ $p->isi }}</div>
            <div class="mt-1 text-xs text-base-content/50">
                {{ \App\Models\PenerbitanRapor::tanggalIndonesia($p->tampil_mulai) }}
                @if ($p->tanggal_kegiatan) · kegiatan {{ \App\Models\PenerbitanRapor::tanggalIndonesia($p->tanggal_kegiatan) }} @endif
            </div>
        </a>
    </li>
    @endforeach
</ul>
@endif
