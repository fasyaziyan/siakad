{{--
    Tagihan dan pembayaran untuk siswa sendiri atau orang tuanya (tanpa yang
    dibatalkan). $tagihan, $pembayaran, $sisa, $kuitansi (closure ke link kuitansi).
--}}
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-card judul="Tagihan sekolah" :keterangan="$sisa > 0 ? 'Sisa yang belum dibayar '.$rp($sisa) : 'Semua tagihan sudah lunas.'" :padding="false">
    @if ($tagihan->isEmpty())
    <p class="px-6 py-8 text-center text-base-content/60">Belum ada tagihan.</p>
    @else
    <ul class="divide-y divide-base-300">
        @foreach ($tagihan as $t)
        <li class="flex flex-wrap items-center gap-3 px-6 py-3">
            <span class="flex-1">
                <span class="block font-medium">{{ $t->nama }}</span>
                <span class="block text-xs text-base-content/60">
                    {{ $rp($t->harusDibayar()) }}@if ($t->potongan > 0), sudah dipotong {{ $rp($t->potongan) }}@endif
                    @if ($t->jatuh_tempo) · jatuh tempo {{ \App\Models\PenerbitanRapor::tanggalIndonesia($t->jatuh_tempo) }} @endif
                </span>
            </span>
            @if ($t->sisa() === 0)
            <span class="badge badge-success badge-soft">Lunas</span>
            @else
            <span @class(['badge badge-soft whitespace-nowrap', 'badge-warning' => $t->lewatJatuhTempo(), 'badge-info' => ! $t->lewatJatuhTempo()])>Sisa {{ $rp($t->sisa()) }}</span>
            @endif
        </li>
        @endforeach
    </ul>
    @endif
</x-card>

<x-card judul="Pembayaran" keterangan="Kuitansi bisa dibuka dan dicetak lagi." :padding="false">
    @if ($pembayaran->isEmpty())
    <p class="px-6 py-8 text-center text-base-content/60">Belum ada pembayaran.</p>
    @else
    <ul class="divide-y divide-base-300">
        @foreach ($pembayaran as $p)
        <li class="flex flex-wrap items-center gap-3 px-6 py-3">
            <span class="flex-1">
                <span class="block font-medium">{{ \App\Models\PenerbitanRapor::tanggalIndonesia($p->tanggal) }} · {{ $p->rupiah() }}</span>
                <span class="block text-xs text-base-content/60">{{ $p->nomor }} · {{ $p->rincian->map(fn ($r) => $r->tagihan?->nama)->filter()->join(', ') }}</span>
            </span>
            <a href="{{ $kuitansi($p) }}" target="_blank" class="btn btn-outline border-base-300 btn-sm"><span class="icon-[lucide--printer] size-4"></span> Kuitansi</a>
        </li>
        @endforeach
    </ul>
    @endif
</x-card>
