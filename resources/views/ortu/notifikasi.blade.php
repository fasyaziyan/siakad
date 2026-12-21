@extends('layout.master')
@section('title', 'Siakad | Notifikasi')
@section('content')
<x-page-header judul="Notifikasi" icon="icon-[lucide--bell]" keterangan="Kabar dari sekolah tentang anak Anda.">
    @if ($notifikasi->whereNull('dibaca_pada')->isNotEmpty())
    <form action="{{ route('ortu.notifikasi.baca_semua') }}" method="post">
        @csrf
        <button type="submit" class="btn btn-ghost">
            <span class="icon-[lucide--check-check] size-4"></span> Tandai semua dibaca
        </button>
    </form>
    @endif
</x-page-header>

@include('layout._pesan')
@if (Session::has('error'))
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>{{ Session::get('error') }}</span>
</div>
@endif

<div class="grid gap-6 xl:grid-cols-3">
    <x-card judul="Terbaru" :padding="false" class="xl:col-span-2">
        @if ($notifikasi->isEmpty())
        <p class="px-6 py-10 text-center text-base-content/60">Belum ada notifikasi.</p>
        @else
        <ul class="divide-y divide-base-300">
            @foreach ($notifikasi as $n)
            <li>
                <a href="{{ route('ortu.notifikasi.buka', $n) }}" @class(['flex items-start gap-4 px-6 py-4 hover:bg-base-200/50', 'bg-primary/5' => $n->dibaca_pada === null])>
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-primary/10 text-primary">
                        <span class="{{ $n->ikon() }} size-5"></span>
                    </span>
                    <span class="flex-1">
                        <span class="flex items-center gap-2 font-medium">
                            {{ $n->judul }}
                            @if ($n->dibaca_pada === null)
                            <span class="badge badge-primary badge-xs">Baru</span>
                            @endif
                        </span>
                        <span class="block text-sm text-base-content/70">{{ $n->isi }}</span>
                        <span class="block text-xs text-base-content/50">{{ \App\Support\WaktuSekolah::tampil($n->tampil_pada)->locale('id')->translatedFormat('j F Y, H.i') }}</span>
                    </span>
                    <span class="icon-[lucide--chevron-right] mt-2 size-5 text-base-content/40"></span>
                </a>
            </li>
            @endforeach
        </ul>
        @endif
    </x-card>

    <form action="{{ route('ortu.notifikasi.simpan') }}" method="post">
        @csrf
        <x-card judul="Pengaturan">
            <div class="grid gap-4">
                <div>
                    <p class="mb-2 text-sm font-medium">Beri tahu saya tentang</p>
                    @foreach ($jenis as $kunci => $nama)
                    <label class="label mb-2 flex items-start gap-3 whitespace-normal text-base-content">
                        <input type="hidden" name="jenis[{{ $kunci }}]" value="0">
                        <input type="checkbox" class="checkbox checkbox-sm" name="jenis[{{ $kunci }}]" value="1" @checked(old('jenis.'.$kunci, $ortu->mau($kunci)))>
                        {{ $nama }}
                    </label>
                    @endforeach
                </div>

                @if ($pushTersedia)
                <div class="border-t border-base-300 pt-4" data-push-ortu data-kunci="{{ $kunciPush }}"
                    data-simpan="{{ route('ortu.notifikasi.push.simpan') }}" data-hapus="{{ route('ortu.notifikasi.push.hapus') }}">
                    <p class="mb-1 text-sm font-medium">Notifikasi di HP</p>
                    <p class="mb-3 text-sm text-base-content/60" data-push-pesan>Memeriksa HP ini...</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary btn-sm" data-push-nyala hidden>
                            <span class="icon-[lucide--bell-ring] size-4"></span> Nyalakan di HP ini
                        </button>
                        <button type="button" class="btn btn-ghost btn-sm" data-push-mati hidden>
                            <span class="icon-[lucide--bell-off] size-4"></span> Matikan di HP ini
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-base-content/50">Di iPhone, tambahkan siakad ke Layar Utama dulu (tombol Bagikan, lalu Tambah ke Layar Utama), lalu buka dari ikon itu.</p>
                    @if ($jumlahHp > 0)
                    <p class="mt-2 text-xs text-base-content/50">Nyala di {{ $jumlahHp }} HP atau browser.
                        <button type="submit" form="push-hapus-semua" class="link">Matikan di semua HP</button>
                    </p>
                    @endif
                </div>
                @endif

                @if ($emailTersedia)
                <div class="border-t border-base-300 pt-4">
                    <x-input label="Email (boleh kosong)" name="email" type="email" :value="old('email', $ortu->email)" placeholder="nama@gmail.com" inputmode="email"
                        bantuan="Setelah disimpan, kami kirim tautan konfirmasi ke email ini." />
                    @if ($ortu->email && $ortu->email_terkonfirmasi_pada === null)
                    <div class="mb-3 flex flex-wrap items-center gap-2 text-sm text-warning">
                        <span class="icon-[lucide--mail-warning] size-4"></span> Belum dikonfirmasi.
                        <button type="submit" form="kirim-ulang" class="link">Kirim ulang tautan</button>
                    </div>
                    @elseif ($ortu->email_terkonfirmasi_pada)
                    <p class="mb-3 flex items-center gap-2 text-sm text-success">
                        <span class="icon-[lucide--mail-check] size-4"></span> Email sudah dikonfirmasi.
                    </p>
                    @endif
                    <label class="label flex items-start gap-3 whitespace-normal text-base-content">
                        <input type="hidden" name="pakai_email" value="0">
                        <input type="checkbox" class="checkbox checkbox-sm" name="pakai_email" value="1" @checked(old('pakai_email', $ortu->notifikasi['email'] ?? true))>
                        Kirim juga ke email
                    </label>
                </div>
                @elseif (! $pushTersedia)
                <p class="border-t border-base-300 pt-4 text-sm text-base-content/60">Notifikasi tampil di halaman ini. Sekolah belum menyediakan notifikasi lewat HP atau email.</p>
                @endif
            </div>
            <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </x-card>
    </form>
    @if ($jumlahHp > 0)
    <form id="push-hapus-semua" action="{{ route('ortu.notifikasi.push.hapus_semua') }}" method="post" class="hidden">@csrf</form>
    @endif
    @if ($emailTersedia && $ortu->email && $ortu->email_terkonfirmasi_pada === null)
    <form id="kirim-ulang" action="{{ route('ortu.notifikasi.kirim_ulang') }}" method="post" class="hidden">@csrf</form>
    @endif
</div>
@endsection
