{{-- Status langganan sekolah: baca saja untuk semua orang, peringatan untuk admin. --}}
@php($langganan = \App\Support\Langganan::untuk())
@php($admin = Auth::guard('user')->check())
@if ($langganan->bacaSaja())
<div role="alert" class="alert alert-error rounded-none border-x-0 border-t-0" data-langganan="baca_saja">
    <span class="icon-[lucide--lock] size-5"></span>
    <span>
        Mode baca saja: masa langganan sekolah ini berakhir {{ $langganan->sampai->translatedFormat('j F Y') }}. Data masih bisa dilihat dan dicetak, tapi tidak bisa diubah.
        @if ($admin)
        <a href="{{ route('langganan.show') }}" class="link font-medium">Lihat cara memperpanjang</a>
        @else
        Hubungi admin sekolah.
        @endif
    </span>
</div>
@elseif ($admin && $langganan->status === \App\Support\Langganan::TENGGANG)
<div role="alert" class="alert alert-warning rounded-none border-x-0 border-t-0" data-langganan="tenggang">
    <span class="icon-[lucide--triangle-alert] size-5"></span>
    <span>
        Masa langganan sekolah berakhir {{ $langganan->sampai->translatedFormat('j F Y') }}. Mulai {{ $langganan->tenggangSampai->copy()->addDay()->translatedFormat('j F Y') }} siakad jadi baca saja kalau belum diperpanjang.
        <a href="{{ route('langganan.show') }}" class="link font-medium">Lihat tagihan</a>
    </span>
</div>
@elseif ($admin && $langganan->status === \App\Support\Langganan::SEGERA_HABIS)
<div role="alert" class="alert alert-info alert-soft rounded-none border-x-0 border-t-0" data-langganan="segera_habis">
    <span class="icon-[lucide--calendar-clock] size-5"></span>
    <span>
        Langganan siakad berlaku sampai {{ $langganan->sampai->translatedFormat('j F Y') }} ({{ $langganan->sisaHari() }} hari lagi).
        <a href="{{ route('langganan.show') }}" class="link font-medium">Lihat langganan</a>
    </span>
</div>
@endif
