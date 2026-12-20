<footer class="px-8 py-4 text-xs text-base-content/50">
    Sistem Informasi Akademik E-Rapot &middot; {{ $sekolahIni?->nama }} &middot;
    @if (Auth::guard('user')->check())
    <a href="{{ route('catatan-perubahan') }}" class="link link-hover">versi {{ config('siakad.versi') }}</a>
    @else
    versi {{ config('siakad.versi') }}
    @endif
</footer>
