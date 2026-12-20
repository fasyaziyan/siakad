{{-- Pesan berhasil, kesalahan form, dan password admin yang baru dibuat (ditampilkan sekali). --}}
@include('layout._pesan')
@if (is_array($akun = session('password_admin')))
<div role="alert" class="alert alert-warning alert-soft mb-6 items-start">
    <span class="icon-[lucide--key-round] size-5"></span>
    <div class="space-y-1">
        <div class="font-semibold">Password admin, hanya ditampilkan sekali</div>
        <div>Email: <span class="font-mono">{{ $akun['email'] ?? '' }}</span></div>
        <div>Password: <span class="font-mono select-all" data-password-admin>{{ $akun['password'] ?? '' }}</span></div>
        <div class="text-sm">Kirim ke admin sekolah lewat jalur pribadi dan minta diganti setelah login.</div>
    </div>
</div>
@endif
