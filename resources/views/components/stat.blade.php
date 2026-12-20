@props(['label', 'nilai', 'icon', 'warna' => 'bg-primary/10 text-primary'])
{{-- Satu angka ringkasan di dashboard. icon dan warna ditulis sebagai kelas lengkap. --}}
<div class="card border border-base-300 bg-base-100">
    <div class="card-body flex-row items-center gap-4 p-5">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $warna }}">
            <span class="{{ $icon }} size-6"></span>
        </span>
        <div>
            <div class="text-sm text-base-content/60">{{ $label }}</div>
            <div @class(['font-bold tabular-nums', 'text-3xl' => is_numeric($nilai), 'text-lg leading-snug' => ! is_numeric($nilai)])>{{ $nilai }}</div>
        </div>
    </div>
</div>
