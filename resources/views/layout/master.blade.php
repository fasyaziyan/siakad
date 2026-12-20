<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>@yield('title')</title>
    <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" />

    {{--
        Urutan CSS sama seperti dulu: ikon dan library awal, tema Purple Admin
        (public/css/style.css), lalu Bootstrap 4.6 dan library lain.
        Library datang dari npm lewat Vite (npm run build), bukan CDN lagi.
    --}}
    <link rel="stylesheet" href="{{ asset('vendors/mdi/css/materialdesignicons.min.css') }}">
    @vite('resources/css/vendor-awal.css')
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body>
    <div class="container-scroller">
        @include('layout.navbar')
        <div class="container-fluid page-body-wrapper" style="padding-left: 0; padding-right: 0; padding-top: 50px">
            @include('layout.sidebar')
            <div class="main-panel">
                <div class="content-wrapper" style="padding-top: 20px;">
                    @yield('content')
                </div>
                @include('layout.footer')
            </div>
        </div>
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
