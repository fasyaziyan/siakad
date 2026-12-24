<!DOCTYPE html>
<html lang="id" data-theme="siakad" @class(['sidebar-ciut' => request()->cookie('sidebar_ciut') === '1'])>

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <link rel="icon" href="{{ \App\Support\TampilanSekolah::untuk()->urlLogo() ?? asset('images/favicon.ico') }}">
    @if (Auth::guard('ortu')->check() && \App\Support\PengirimPush::aktif() && app(\App\Services\NotifikasiOrtu::class)->aktif())
    {{-- Halaman orang tua bisa ditambahkan ke layar utama HP untuk notifikasi (docs/notifikasi-ortu.md). --}}
    <link rel="manifest" href="{{ route('ortu.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/ikon-192.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="{{ \App\Support\TampilanSekolah::untuk()->warnaUtama() }}">
    @endif

    {{-- Tailwind CSS 4 + daisyUI 5 dan library JS, dibundel Vite (npm run build). --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($css = \App\Support\TampilanSekolah::untuk()->css())
    {{-- Warna yang dipilih sekolah, menggantikan warna tema di app.css. --}}
    <style>{!! $css !!}</style>
    @endif
</head>

<body class="min-h-screen">
    <div class="drawer lg:drawer-open">
        <input id="sidebar" type="checkbox" class="drawer-toggle">
        <div class="drawer-content flex min-h-screen min-w-0 flex-col">
            @include('layout.navbar')
            @if (session()->has(\App\Http\Controllers\MasukPengelolaController::SESI))
            {{-- Pengelola siakad sedang masuk sebagai admin untuk membantu (dicatat di log pengelola). --}}
            <div role="alert" class="alert alert-warning rounded-none border-x-0 border-t-0" data-spanduk-pengelola>
                <span class="icon-[lucide--life-buoy] size-5"></span>
                <span>Pengelola siakad sedang membantu sekolah ini sebagai {{ auth('user')->user()?->name }}. Semua kunjungan ini tercatat.</span>
                <form action="{{ route('masuk-pengelola.selesai') }}" method="post">
                    @csrf
                    <button type="submit" class="btn btn-sm">Selesai</button>
                </form>
            </div>
            @endif
            @include('layout._langganan')
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
            @include('layout.footer')
        </div>
        @include('layout.sidebar')
    </div>
    {{--
        Script di @section('script') ditulis sebagai <script type="module">,
        supaya jalan setelah resources/js/app.js memasang jQuery, DataTables,
        select2, SweetAlert2 dan library lain.
    --}}
    @yield('script')
</body>

</html>
