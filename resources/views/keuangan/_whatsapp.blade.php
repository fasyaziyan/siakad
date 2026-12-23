{{-- Tombol pengingat tagihan lewat WhatsApp. $w dari PengingatWhatsApp::status(); null: tidak ada tagihan yang harus dibayar. --}}
@if ($w)
@if ($w->terakhir)
<span class="text-xs text-base-content/60">Diingatkan {{ $w->terakhir->format('d-m-Y') }}</span>
@endif
@if ($w->nomor)
<a href="{{ route('keuangan.whatsapp', $s) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm" title="Buka WhatsApp dengan pesan pengingat untuk {{ \App\Support\NomorHp::tampil($w->nomor) }}">
    <span class="icon-[lucide--message-circle] size-4"></span> Ingatkan
</a>
@else
<span class="text-xs text-base-content/60">Belum ada HP orang tua</span>
@endif
@endif
