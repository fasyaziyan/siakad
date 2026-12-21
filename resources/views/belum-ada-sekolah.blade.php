<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Belum ada sekolah - {{ config('app.name') }}</title>
</head>
<body style="font-family: system-ui, sans-serif; max-width: 36rem; margin: 4rem auto; padding: 0 1rem; color: #1f2937; line-height: 1.6">
    {{-- Tampil hanya kalau database belum punya sekolah sama sekali (instal baru). --}}
    <h1 style="font-size: 1.4rem">Belum ada sekolah di siakad ini</h1>
    <p>Instalasi sudah berjalan, tetapi belum ada sekolah yang bisa dibuka. Pengelola server bisa membuat sekolah pertama beserta akun admin-nya dengan perintah:</p>
    <pre style="background: #f3f4f6; padding: .75rem; border-radius: .375rem; overflow-x: auto">php artisan siakad:sekolah-baru</pre>
    <p>Langkah lengkapnya ada di <code>docs/deploy.md</code>.</p>
</body>
</html>
