<!DOCTYPE html>
<html lang="id" data-theme="siakad" @class(['sidebar-ciut' => request()->cookie('sidebar_ciut') === '1'])>

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" />

    {{-- Tailwind CSS 4 + daisyUI 5 dan library JS, dibundel Vite (npm run build). --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="min-h-screen">
    <div class="drawer lg:drawer-open">
        <input id="sidebar" type="checkbox" class="drawer-toggle">
        <div class="drawer-content flex min-h-screen min-w-0 flex-col">
            @include('layout.navbar')
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
            @include('layout.footer')
        </div>
        @include('layout.sidebar')
    </div>
    @livewireScripts
    {{--
        Script di @section('script') ditulis sebagai <script type="module">,
        supaya jalan setelah resources/js/app.js memasang jQuery, DataTables,
        select2, SweetAlert2 dan library lain.
    --}}
    @yield('script')
</body>

</html>
