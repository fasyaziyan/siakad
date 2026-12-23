<!doctype html>
<html lang="id" data-theme="siakad">

<head>
    <title>SIAKAD</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ \App\Support\TampilanSekolah::untuk()->urlLogo() ?? asset('images/favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/login.js'])
    @if ($css = \App\Support\TampilanSekolah::untuk()->css())
    {{-- Warna yang dipilih sekolah, menggantikan warna tema di app.css. --}}
    <style>{!! $css !!}</style>
    @endif
</head>

<body class="min-h-screen bg-base-100">
    <div class="grid min-h-screen lg:grid-cols-2">
        <section class="relative hidden flex-col justify-between overflow-hidden latar-sekolah p-12 text-white lg:flex">
            <div class="flex items-center gap-3">
                <img src="{{ $sekolahIni?->logo() ?? asset('images/ikon-192.png') }}" alt="" class="h-11 w-auto rounded-xl bg-white/90 p-1">
                <span class="text-lg font-semibold">{{ $sekolahIni?->nama }}</span>
            </div>
            <div>
                <h1 class="text-4xl font-bold leading-tight">Nilai dan rapot siswa,<br>rapi di satu tempat.</h1>
                <p class="mt-4 max-w-md text-white/90">Guru mengisi nilai, wali kelas menyusun rapot, dan siswa melihat hasilnya kapan saja.</p>
            </div>
            <p class="text-sm text-white/70">Sistem Informasi Akademik E-Rapot</p>
            <span class="icon-[lucide--graduation-cap] pointer-events-none absolute -right-16 -bottom-16 size-96 text-white/10"></span>
        </section>

        <section class="flex items-center justify-center bg-base-200 p-6 sm:p-10 lg:bg-base-100">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex flex-col items-center text-center lg:hidden">
                    <img src="{{ $sekolahIni?->logo() ?? asset('images/ikon-192.png') }}" alt="" class="h-16 w-auto">
                    <div class="mt-3 text-sm font-medium">Sistem Informasi Akademik E-Rapot</div>
                    <div class="text-sm text-base-content/60">{{ $sekolahIni?->nama }}</div>
                </div>

                <h2 class="text-2xl font-bold tracking-tight">Selamat datang</h2>
                @php
    $loginOrtu = \App\Support\ModulSekolah::nyala('ortu');
    $labelLogin = $loginOrtu ? 'Email, NISN, NIP atau nomor HP' : 'Email, NISN atau NIP';
@endphp
                <p class="mt-1 mb-8 text-base-content/60">Siswa masuk dengan NISN, guru dengan NIP atau email, admin dengan email.@if ($loginOrtu) Orang tua masuk dengan nomor HP.@endif</p>

                <form action="{{ route('postlogin') }}" method="post" class="flex flex-col gap-4">
                    @csrf
                    <div>
                        <label class="floating-label">
                            <span>{{ $labelLogin }}</span>
                            <label @class(['input h-12 w-full', 'input-error' => $errors->has('login')])>
                                <span class="icon-[lucide--user-round] size-4 opacity-50"></span>
                                <input type="text" name="login" value="{{ old('login') }}" placeholder="{{ $labelLogin }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
                            </label>
                        </label>
                        @error('login')
                        <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="floating-label">
                            <span>Password</span>
                            <label @class(['input h-12 w-full', 'input-error' => $errors->has('password')])>
                                <span class="icon-[lucide--lock] size-4 opacity-50"></span>
                                <input id="password-field" type="password" name="password" placeholder="Password" autocomplete="current-password" required>
                                <button type="button" class="btn btn-ghost btn-xs btn-square" data-lihat-password="#password-field" aria-label="Lihat password">
                                    <span class="icon-[lucide--eye] size-4 opacity-60" data-ikon-mata></span>
                                    <span class="icon-[lucide--eye-off] hidden size-4 opacity-60" data-ikon-mata-tutup></span>
                                </button>
                            </label>
                        </label>
                        @error('password')
                        <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary mt-2 h-12">
                        Masuk <span class="icon-[lucide--arrow-right] size-4"></span>
                    </button>
                </form>
                @if (\App\Http\Controllers\PrivasiController::terbit())
                <p class="mt-6 text-center text-sm text-base-content/60"><a href="{{ route('privasi') }}" class="link">Kebijakan privasi</a></p>
                @endif
            </div>
        </section>
    </div>

    @if (Session::has('error'))
    <script type="module">
        Swal.fire({
            icon: 'error',
            title: 'Gagal masuk',
            text: @json((string) session('error')),
        })

    </script>
    @elseif (Session::has('nonaktif'))
    <script type="module">
        Swal.fire({
            icon: 'info',
            title: 'Akun tidak aktif',
            text: @json(is_string(session('nonaktif')) ? session('nonaktif') : 'Akun siswa ini sudah tidak aktif karena lulus atau keluar. Untuk rapot, hubungi wali kelas atau admin sekolah.'),
        })

    </script>
    @endif
</body>

</html>
