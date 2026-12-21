@php
    $pengguna = Auth::guard('user')->user() ?? Auth::guard('guru')->user() ?? Auth::guard('siswa')->user() ?? Auth::guard('ortu')->user();
    $namaPengguna = Auth::guard('user')->check() ? $pengguna->name
        : (Auth::guard('guru')->check() ? $pengguna->nama_guru : $pengguna?->nama);
    $peran = Auth::guard('user')->check() ? 'Administrator'
        : (Auth::guard('guru')->check() ? 'Guru' : (Auth::guard('siswa')->check() ? 'Siswa' : 'Orang tua'));
    // Lonceng notifikasi untuk orang tua (modul notifikasi).
    $notifBelum = null;
    if ($peran === 'Orang tua' && app(\App\Services\NotifikasiOrtu::class)->aktif()) {
        $notifBelum = app(\App\Services\NotifikasiOrtu::class)->belumDibaca($pengguna);
    }
    $inisial = collect(preg_split('/\s+/', trim((string) $namaPengguna)))->filter()->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
@endphp
<header class="sticky top-0 z-20 flex h-16 items-center gap-2 border-b border-base-300 bg-base-100/90 px-4 backdrop-blur sm:px-6">
    <label for="sidebar" class="btn btn-ghost btn-square btn-sm lg:hidden" aria-label="Buka menu">
        <span class="icon-[lucide--menu] size-5"></span>
    </label>
    <button type="button" class="btn btn-ghost btn-square btn-sm max-lg:hidden" data-ciutkan-sidebar aria-label="Ciutkan menu">
        <span class="icon-[lucide--panel-left] size-5"></span>
    </button>
    <div class="hidden items-center gap-2 text-sm text-base-content/60 sm:flex">
        <span class="icon-[lucide--calendar] size-4"></span>
        {{ \App\Support\WaktuSekolah::sekarang()->locale('id')->translatedFormat('l, d F Y') }}
    </div>

    @if ($notifBelum !== null)
    <a href="{{ route('ortu.notifikasi.index') }}" class="btn btn-ghost btn-square btn-sm ml-auto relative" aria-label="Notifikasi{{ $notifBelum > 0 ? ', '.$notifBelum.' belum dibaca' : '' }}">
        <span class="icon-[lucide--bell] size-5"></span>
        @if ($notifBelum > 0)
        <span class="badge badge-primary badge-xs absolute -right-1 -top-1">{{ $notifBelum > 9 ? '9+' : $notifBelum }}</span>
        @endif
    </a>
    @endif
    <div @class(['dropdown dropdown-end', 'ml-auto' => $notifBelum === null])>
        <div tabindex="0" role="button" class="btn btn-ghost h-auto gap-3 px-2 py-1 font-normal">
            <div class="avatar avatar-placeholder">
                <div class="w-9 rounded-full bg-primary text-primary-content">
                    <span class="text-sm font-semibold">{{ $inisial }}</span>
                </div>
            </div>
            <div class="hidden text-left leading-tight sm:block">
                <div class="text-sm font-semibold">{{ $namaPengguna }}</div>
                <div class="text-xs text-base-content/50">{{ $peran }}</div>
            </div>
            <span class="icon-[lucide--chevron-down] size-4 text-base-content/50"></span>
        </div>
        <ul tabindex="0" class="menu dropdown-content z-30 mt-2 w-52 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
            <li>
                <a href="{{ route('password.edit') }}">
                    <span class="icon-[lucide--key-round] size-4"></span> Ganti password
                </a>
            </li>
            <li>
                <form action="{{ route('logout') }}" method="POST" class="contents">
                    @csrf
                    <button type="submit" class="text-error">
                        <span class="icon-[lucide--log-out] size-4"></span> Keluar
                    </button>
                </form>
            </li>
        </ul>
    </div>
</header>
