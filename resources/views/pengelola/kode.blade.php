<!doctype html>
<html lang="id" data-theme="siakad">

<head>
    <title>Kode Verifikasi | Pengelola Siakad</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" />
    @vite(['resources/css/app.css', 'resources/js/login.js'])
</head>

<body class="grid min-h-screen place-items-center bg-base-200 p-6">
    <div class="card w-full max-w-sm border border-base-300 bg-base-100">
        <div class="card-body gap-6">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-2xl bg-primary/10 text-primary">
                    <span class="icon-[lucide--shield-check] size-6"></span>
                </span>
                <div>
                    <h1 class="text-xl font-bold">Kode verifikasi</h1>
                    <p class="text-sm text-base-content/60">Buka aplikasi authenticator di HP kamu, lalu ketik kode 6 angka untuk Siakad.</p>
                </div>
            </div>

            <form action="{{ route('pengelola.login.kode.post') }}" method="post" class="flex flex-col gap-4">
                @csrf
                <label class="floating-label">
                    <span>Kode 6 angka</span>
                    <input type="text" name="kode" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" placeholder="Kode 6 angka" autocomplete="one-time-code" required autofocus
                        @class(['input h-12 w-full', 'input-error' => $errors->has('kode')])>
                </label>
                @error('kode')
                <p class="text-sm text-error">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn btn-primary h-12">Masuk</button>
            </form>
            <a href="{{ route('pengelola.login') }}" class="link text-sm text-base-content/60">Kembali ke login</a>
        </div>
    </div>
</body>

</html>
