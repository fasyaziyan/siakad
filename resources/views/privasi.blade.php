<!doctype html>
<html lang="id" data-theme="siakad">

<head>
    <title>Kebijakan Privasi | {{ config('siakad.produk.nama') ?: 'Siakad' }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" />
    @vite(['resources/css/app.css'])
</head>

<body class="min-h-screen bg-base-200 p-4 sm:p-8">
    <main class="mx-auto max-w-3xl">
        @if ($pratinjau)
        <div role="alert" class="alert alert-warning alert-soft mb-6 items-start">
            <span class="icon-[lucide--info] size-5"></span>
            <div class="space-y-1">
                <div class="font-semibold">Pratinjau, belum terbit</div>
                <div class="text-sm">Teks ini templat dan belum dicek ahli hukum. Ubah resources/privasi.md kalau perlu, lalu isi SIAKAD_PRIVASI_TERBIT=true dan SIAKAD_PRIVASI_TANGGAL di .env supaya /privasi terbit dan tautannya muncul di halaman login. Nama sekolah diganti nama sekolah yang dibuka.</div>
            </div>
        </div>
        @endif

        <div class="card border border-base-300 bg-base-100">
            <div class="card-body">
                <h1 class="text-2xl font-bold">Kebijakan Privasi {{ config('siakad.produk.nama') ?: 'Siakad' }}</h1>
                <div class="space-y-3 leading-relaxed [&_h2]:mt-4 [&_h2]:text-lg [&_h2]:font-bold [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-5 [&_strong]:font-semibold">
                    {!! $isi !!}
                </div>
            </div>
        </div>
        @unless ($pratinjau)
        <p class="mt-6 text-center text-sm"><a href="{{ url('/') }}" class="link">Kembali</a></p>
        @endunless
    </main>
</body>

</html>
