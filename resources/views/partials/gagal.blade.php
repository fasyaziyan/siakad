{{-- Pesan gagal (session 'gagal') di atas daftar, misalnya hapus yang ditolak tanpa JavaScript. --}}
@if (session('gagal'))
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>{{ session('gagal') }}</span>
</div>
@endif
