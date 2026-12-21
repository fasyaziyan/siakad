@php
    $nama = $produk['nama'] ?: 'Siakad';
    $wa = $produk['whatsapp'] ? 'https://wa.me/'.$produk['whatsapp'].'?text='.rawurlencode('Halo, saya ingin tahu lebih lanjut tentang '.$nama.' untuk sekolah kami.') : null;
    $email = $produk['email'] ? 'mailto:'.$produk['email'].'?subject='.rawurlencode('Tentang '.$nama) : null;
    $hubungi = $wa ?? $email;
    $fitur = [
        ['icon-[lucide--file-text]', 'Rapor Kurikulum Merdeka', 'Nilai per tujuan pembelajaran, nilai akhir dan deskripsi capaian yang tersusun otomatis. Ekstrakurikuler dan kokurikuler ikut di rapor, termasuk Panca Cinta untuk madrasah.'],
        ['icon-[lucide--printer]', 'Cetak rapor satu kelas', 'Rapor diterbitkan per kelas, dicetak sekaligus dalam satu PDF, dan leger nilai kelas bisa diunduh sebagai Excel.'],
        ['icon-[lucide--calendar-check-2]', 'Presensi harian', 'Wali kelas atau guru piket mengisi hadir, sakit, izin dan alpa dari HP. Angka ketidakhadiran di rapor terhitung sendiri.'],
        ['icon-[lucide--users]', 'Akun orang tua', 'Orang tua masuk dengan nomor HP untuk melihat rapor yang sudah terbit, presensi dan pengumuman anaknya.'],
        ['icon-[lucide--megaphone]', 'Pengumuman dan agenda', 'Info libur, ujian dan pembagian rapor untuk guru, siswa, orang tua, atau satu kelas saja.'],
        ['icon-[lucide--file-spreadsheet]', 'Mulai cepat dari Excel', 'Data guru dan siswa diimpor dari Excel dengan pratinjau sebelum disimpan. Mata pelajaran bawaan sesuai jenjang tinggal disesuaikan.'],
    ];
    $aman = [
        'Data setiap sekolah terpisah dari sekolah lain.',
        'NIK siswa disimpan terenkripsi, password tidak bisa dibaca siapa pun.',
        'Catatan siapa melihat, mengubah dan mencetak data siswa, bisa dibaca admin sekolah.',
        'Backup otomatis setiap malam.',
        'Data sekolah bisa diunduh utuh kapan saja sekolah memintanya.',
    ];
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="siakad">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $nama }} | Sistem informasi akademik untuk sekolah dan madrasah</title>
    <meta name="description" content="Rapor Kurikulum Merdeka, presensi harian, akun orang tua dan pengumuman sekolah dalam satu aplikasi.">
    <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" />
    @vite(['resources/css/app.css'])
</head>

<body class="bg-base-100 text-base-content">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-8">
        <div class="flex items-center gap-2 text-lg font-bold">
            <span class="grid size-9 place-items-center rounded-xl bg-primary/10 text-primary">
                <span class="icon-[lucide--graduation-cap] size-5"></span>
            </span>
            {{ $nama }}
        </div>
        @if ($hubungi)
        <a href="{{ $hubungi }}" class="btn btn-primary btn-sm" rel="noopener">Hubungi kami</a>
        @endif
    </header>

    <main>
        <section class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-8 lg:grid-cols-2 lg:py-20">
            <div>
                <h1 class="text-4xl font-bold leading-tight tracking-tight sm:text-5xl">Rapor, presensi dan data sekolah dalam satu aplikasi</h1>
                <p class="mt-5 text-lg text-base-content/70">{{ $nama }} membantu sekolah dan madrasah menyusun rapor Kurikulum Merdeka, mencatat presensi harian, dan memberi orang tua akses ke rapor anaknya. Cukup lewat browser, di komputer maupun HP.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($hubungi)
                    <a href="{{ $hubungi }}" class="btn btn-primary" rel="noopener">
                        <span class="icon-[lucide--message-circle] size-5"></span> Minta demo
                    </a>
                    @endif
                    <a href="#fitur" class="btn btn-ghost">Lihat fitur</a>
                </div>
                <p class="mt-6 text-sm text-base-content/60">Untuk SD/MI, SMP/MTs, SMA/MA dan SMK, di bawah Kemendikdasmen maupun Kemenag.</p>
            </div>
            <img src="{{ asset('images/produk/dashboard.jpg') }}" alt="Dashboard admin sekolah" class="w-full rounded-2xl border border-base-300 shadow-xl" loading="eager">
        </section>

        <section id="fitur" class="bg-base-200 py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-8">
                <h2 class="text-3xl font-bold tracking-tight">Yang dikerjakan {{ $nama }} untuk sekolah</h2>
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($fitur as [$icon, $judul, $isi])
                    <div class="card border border-base-300 bg-base-100">
                        <div class="card-body">
                            <span class="grid size-11 place-items-center rounded-xl bg-primary/10 text-primary">
                                <span class="{{ $icon }} size-6"></span>
                            </span>
                            <h3 class="mt-2 text-lg font-semibold">{{ $judul }}</h3>
                            <p class="text-base-content/70">{{ $isi }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-8">
            <h2 class="text-3xl font-bold tracking-tight">Dipakai guru, siswa dan orang tua</h2>
            <div class="mt-10 grid items-start gap-8 lg:grid-cols-[2fr_1fr]">
                <figure>
                    <img src="{{ asset('images/produk/input-nilai.jpg') }}" alt="Guru mengisi nilai per tujuan pembelajaran" class="w-full rounded-2xl border border-base-300 shadow" loading="lazy">
                    <figcaption class="mt-3 text-sm text-base-content/60">Guru mengisi nilai per tujuan pembelajaran; nilai akhir dan deskripsi tersusun sendiri.</figcaption>
                </figure>
                <figure>
                    <img src="{{ asset('images/produk/orang-tua-hp.jpg') }}" alt="Halaman orang tua di HP" class="mx-auto w-full max-w-xs rounded-2xl border border-base-300 shadow" loading="lazy">
                    <figcaption class="mt-3 text-center text-sm text-base-content/60">Orang tua melihat presensi dan rapor anak dari HP.</figcaption>
                </figure>
            </div>
        </section>

        <section class="bg-base-200 py-16">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-8 lg:grid-cols-2">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Data siswa dijaga</h2>
                    <p class="mt-4 text-base-content/70">Data siswa adalah data anak. {{ $nama }} disiapkan untuk membantu sekolah menjaganya sesuai UU Pelindungan Data Pribadi.</p>
                </div>
                <ul class="space-y-3">
                    @foreach ($aman as $baris)
                    <li class="flex gap-3">
                        <span class="icon-[lucide--shield-check] mt-0.5 size-5 shrink-0 text-success"></span>
                        <span>{{ $baris }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-8">
            <h2 class="text-3xl font-bold tracking-tight">Cara mulai</h2>
            <ol class="mt-10 grid gap-6 sm:grid-cols-3">
                @foreach ([['Lihat demo', 'Kami tunjukkan '.$nama.' dengan data sekolah contoh, dan Anda bisa mencobanya sendiri.'], ['Siapkan data', 'Kami buatkan alamat sekolah Anda. Admin sekolah mengisi identitas dan mengimpor guru dan siswa dari Excel.'], ['Mulai dipakai', 'Guru mengisi nilai dan presensi, lalu rapor diterbitkan per kelas.']] as $i => [$judul, $isi])
                <li class="card border border-base-300">
                    <div class="card-body">
                        <span class="text-sm font-semibold text-primary">Langkah {{ $i + 1 }}</span>
                        <h3 class="text-lg font-semibold">{{ $judul }}</h3>
                        <p class="text-base-content/70">{{ $isi }}</p>
                    </div>
                </li>
                @endforeach
            </ol>
        </section>

        @if ($hubungi)
        <section class="bg-primary py-16 text-primary-content">
            <div class="mx-auto flex max-w-6xl flex-col items-start gap-6 px-4 sm:px-8 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Ingin melihat {{ $nama }} untuk sekolah Anda?</h2>
                    <p class="mt-2 opacity-80">Hubungi kami untuk demo dan penawaran.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    @if ($wa)
                    <a href="{{ $wa }}" class="btn" rel="noopener"><span class="icon-[lucide--message-circle] size-5"></span> WhatsApp</a>
                    @endif
                    @if ($email)
                    <a href="{{ $email }}" class="btn btn-ghost border-primary-content/40"><span class="icon-[lucide--mail] size-5"></span> {{ $produk['email'] }}</a>
                    @endif
                </div>
            </div>
        </section>
        @endif
    </main>

    <footer class="mx-auto max-w-6xl px-4 py-8 text-sm text-base-content/50 sm:px-8">
        &copy; {{ now()->year }} {{ config('siakad.penagih.nama') ?: $nama }}
        @if (\App\Http\Controllers\PrivasiController::terbit())
        · <a href="{{ url('/privasi') }}" class="link">Kebijakan privasi</a>
        @endif
    </footer>
</body>

</html>
