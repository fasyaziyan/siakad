@props(['gaya' => 'toast', 'judul' => null])
{{--
    Pesan session('success') untuk halaman yang menampilkannya sebagai toast
    atau popup (bukan kotak alert layout._pesan).
    gaya="toast": judulnya isi pesan. gaya="popup": judul "Berhasil" (atau
    $judul) dengan isi pesan di bawahnya, tertutup sendiri setelah 1,5 detik.
--}}
@if (session()->has('success'))
@php
    $pesan = $gaya === 'popup'
        ? ['jenis' => 'popup', 'icon' => 'success', 'judul' => $judul ?? 'Berhasil', 'teks' => (string) session('success'), 'timer' => 1500]
        : ['jenis' => 'toast', 'icon' => 'success', 'judul' => $judul ?? (string) session('success')];
@endphp
<script type="application/json" data-flash>@json([$pesan])</script>
@endif
