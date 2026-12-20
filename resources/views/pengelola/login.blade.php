<!doctype html>
<html lang="id" data-theme="siakad">

<head>
    <title>Login Pengelola | Siakad</title>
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
                    <h1 class="text-xl font-bold">Pengelola Siakad</h1>
                    <p class="text-sm text-base-content/60">Untuk mengurus semua sekolah.</p>
                </div>
            </div>

            <form action="{{ route('pengelola.login.post') }}" method="post" class="flex flex-col gap-4">
                @csrf
                <label class="floating-label">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" autocomplete="username" required autofocus
                        @class(['input h-12 w-full', 'input-error' => $errors->has('email')])>
                </label>
                <label class="floating-label">
                    <span>Password</span>
                    <input type="password" name="password" placeholder="Password" autocomplete="current-password" required class="input h-12 w-full">
                </label>
                @error('email')
                <p class="text-sm text-error">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn btn-primary h-12">Masuk</button>
            </form>
        </div>
    </div>
</body>

</html>
