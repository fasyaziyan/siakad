@extends('pengelola.layout')
@section('title', 'Keamanan Akun')
@section('content')
<x-page-header judul="Keamanan Akun" icon="icon-[lucide--shield-check]" :breadcrumb="['Pengelola', 'Keamanan Akun']"
    keterangan="Verifikasi dua langkah melindungi data semua sekolah kalau password pengelola bocor." />

@include('pengelola._pesan')

@if ($akun->pakaiDuaLangkah())
<x-card judul="Verifikasi dua langkah">
    <div class="flex flex-wrap items-center gap-4">
        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-success/10 text-success">
            <span class="icon-[lucide--circle-check] size-6"></span>
        </span>
        <div class="flex-1">
            <div class="font-medium">Aktif sejak {{ \App\Support\WaktuSekolah::tampil($akun->dua_langkah_aktif_at)?->translatedFormat('j F Y H:i') }}</div>
            <div class="text-sm text-base-content/60">Setiap login meminta kode dari aplikasi authenticator. Kalau HP hilang, minta orang yang memegang server menjalankan <code>php artisan siakad:pengelola --email={{ $akun->email }} --reset-dua-langkah</code>.</div>
        </div>
    </div>
</x-card>
@else
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--info] size-5"></span>
    <span>Aktifkan verifikasi dua langkah dulu. Halaman pengelola lain baru bisa dibuka setelah ini aktif.</span>
</div>

<form action="{{ route('pengelola.keamanan.aktifkan') }}" method="post">
    @csrf
    <x-card judul="Aktifkan verifikasi dua langkah">
        <ol class="list-decimal space-y-3 pl-5">
            <li>Pasang aplikasi authenticator di HP, misalnya Google Authenticator, Microsoft Authenticator atau Aegis.</li>
            <li>
                Di aplikasi, pilih tambah akun lalu <strong>masukkan kunci penyiapan</strong>. Isi nama akun <strong>Siakad</strong> dan kunci ini (berbasis waktu):
                <div class="mt-2 rounded-box bg-base-200 p-3 font-mono text-lg tracking-wider select-all" data-kunci-dua-langkah>{{ \App\Support\Totp::tampil($rahasia) }}</div>
                <div class="mt-2 text-sm text-base-content/60">Membuka halaman ini di HP yang sama? <a href="{{ $uri }}" class="link">Buka langsung di aplikasi authenticator</a>.</div>
            </li>
            <li>Ketik kode 6 angka yang muncul di aplikasi.</li>
        </ol>
        <div class="mt-4 grid gap-x-6 md:grid-cols-2">
            <x-input label="Kode 6 angka" name="kode" inputmode="numeric" maxlength="7" autofocus />
        </div>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">Aktifkan</button>
        </div>
    </x-card>
</form>
@endif
@endsection
