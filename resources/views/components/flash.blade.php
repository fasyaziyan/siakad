{{--
    Pesan setelah simpan/ubah dan password awal akun baru, di halaman daftar
    (index) tujuan redirect. Dulu script toast-nya disalin di tiap halaman.
    Isinya ditampilkan oleh resources/js/siakad.js (pasangFlash).
--}}
@php
    $pesan = [];
    // Password awal lebih dulu: harus dicatat admin sebelum ditutup.
    $akun = session('password_awal');
    if (is_array($akun)) {
        $pesan[] = ['jenis' => 'password_awal', 'email' => $akun['email'] ?? '', 'password' => $akun['password'] ?? ''];
    }
    foreach (['simpan', 'edit'] as $kunci) {
        if (session()->has($kunci)) {
            $pesan[] = ['jenis' => 'toast', 'icon' => 'success', 'judul' => (string) session($kunci)];
            break;
        }
    }
@endphp
@if ($pesan)
<script type="application/json" data-flash>@json($pesan)</script>
@endif
