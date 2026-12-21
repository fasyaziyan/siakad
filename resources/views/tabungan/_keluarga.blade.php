{{-- Saldo dan riwayat tabungan untuk siswa sendiri atau orang tuanya. $saldo, $riwayat, $bukti (closure ke link bukti). --}}
<x-card judul="Tabungan" :keterangan="'Saldo '.\App\Support\Rupiah::format($saldo)" :padding="false">
    @if ($riwayat->isEmpty())
    <p class="px-6 py-8 text-center text-base-content/60">Belum ada transaksi tabungan.</p>
    @else
    <ul class="divide-y divide-base-300">
        @foreach ($riwayat as $t)
        <li class="flex flex-wrap items-center gap-3 px-6 py-3">
            <span class="flex-1">
                <span class="block font-medium">{{ $t->namaJenis() }} {{ $t->rupiah() }}</span>
                <span class="block text-xs text-base-content/60">{{ \App\Models\PenerbitanRapor::tanggalIndonesia($t->tanggal) }} · {{ $t->nomor }}</span>
            </span>
            <a href="{{ $bukti($t) }}" target="_blank" class="btn btn-outline border-base-300 btn-sm"><span class="icon-[lucide--printer] size-4"></span> Bukti</a>
        </li>
        @endforeach
    </ul>
    @endif
</x-card>
