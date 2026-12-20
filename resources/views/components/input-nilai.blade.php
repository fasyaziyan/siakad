@props(['name', 'value' => null, 'kriteria' => null, 'error' => null, 'label' => null])
{{--
    Satu kotak nilai 0-100 di form input nilai guru. Kosong diberi garis
    merah, di bawah kriteria diberi warna kuning, dan pesan error validasi server
    tampil di bawah kotaknya. Tanda yang sama diperbarui JS selagi mengetik
    (resources/js/form-nilai.js).
--}}
@php
    $kosong = $value === null || $value === '';
    $kurang = ! $kosong && $kriteria !== null && is_numeric($value) && $value < $kriteria;
@endphp
<input type="number" min="0" max="100" step="1" inputmode="numeric" autocomplete="off"
    name="{{ $name }}" value="{{ $value }}" data-nilai
    @if ($label) aria-label="{{ $label }}" @endif
    @if ($error) data-error-server="1" @endif
    {{ $attributes->class(['input input-sm w-24', 'nilai-kosong' => $kosong, 'nilai-kurang' => $kurang, 'is-invalid' => $error]) }}>
@if ($error)
<p class="mt-1 text-xs text-error">{{ $error }}</p>
@endif
<small class="info-nilai" data-info-nilai>@if ($kurang) Di bawah kriteria ({{ $kriteria }}) @endif</small>
