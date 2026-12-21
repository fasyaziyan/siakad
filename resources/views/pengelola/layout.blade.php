<!DOCTYPE html>
<html lang="id" data-theme="siakad">

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pengelola') | Pengelola Siakad</title>
    <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-base-200">
    <header class="navbar border-b border-base-300 bg-base-100 px-4 sm:px-8">
        <div class="flex-1 items-center gap-6">
            <a href="{{ route('pengelola.index') }}" class="flex items-center gap-2 font-semibold">
                <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                    <span class="icon-[lucide--shield-check] size-5"></span>
                </span>
                Pengelola Siakad
            </a>
            <nav class="hidden gap-1 sm:flex">
                <a href="{{ route('pengelola.index') }}" @class(['btn btn-ghost btn-sm', 'btn-active' => request()->routeIs('pengelola.index', 'pengelola.sekolah.*')])>Sekolah</a>
                <a href="{{ route('pengelola.tagihan') }}" @class(['btn btn-ghost btn-sm', 'btn-active' => request()->routeIs('pengelola.tagihan')])>Tagihan</a>
                <a href="{{ route('pengelola.log') }}" @class(['btn btn-ghost btn-sm', 'btn-active' => request()->routeIs('pengelola.log')])>Log</a>
                <a href="{{ route('pengelola.privasi') }}" class="btn btn-ghost btn-sm">Privasi</a>
                <a href="{{ route('pengelola.error') }}" @class(['btn btn-ghost btn-sm', 'btn-active' => request()->routeIs('pengelola.error')])>
                    Error
                    @if ($jumlahError = \App\Models\LogError::baru())
                    <span class="badge badge-error badge-sm">{{ $jumlahError }}</span>
                    @endif
                </a>
            </nav>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('pengelola.keamanan') }}" class="btn btn-ghost btn-sm" title="Keamanan Akun">
                <span class="icon-[lucide--shield-check] size-4"></span>
                <span class="hidden sm:inline">{{ auth('pengelola')->user()?->nama }}</span>
            </a>
            <form action="{{ route('pengelola.logout') }}" method="post">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">
                    <span class="icon-[lucide--log-out] size-4"></span> Keluar
                </button>
            </form>
        </div>
    </header>
    <nav class="flex gap-1 border-b border-base-300 bg-base-100 px-4 py-2 sm:hidden">
        <a href="{{ route('pengelola.index') }}" class="btn btn-ghost btn-sm">Sekolah</a>
        <a href="{{ route('pengelola.tagihan') }}" class="btn btn-ghost btn-sm">Tagihan</a>
        <a href="{{ route('pengelola.log') }}" class="btn btn-ghost btn-sm">Log</a>
        <a href="{{ route('pengelola.privasi') }}" class="btn btn-ghost btn-sm">Privasi</a>
        <a href="{{ route('pengelola.error') }}" class="btn btn-ghost btn-sm">Error</a>
    </nav>
    <main class="mx-auto max-w-6xl p-4 sm:p-8">
        @yield('content')
    </main>
    <footer class="mx-auto max-w-6xl px-4 pb-6 text-xs text-base-content/50 sm:px-8">Siakad versi {{ config('siakad.versi') }}</footer>
    @yield('script')
</body>

</html>
