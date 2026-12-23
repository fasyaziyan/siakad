@extends('layout.master')
@section('title', 'Siakad | Akun Orang Tua')
@section('content')
<x-page-header judul="Akun Orang Tua" icon="icon-[lucide--users]" :breadcrumb="['Siswa & kelas', 'Akun Orang Tua']"
    keterangan="Orang tua login dengan nomor HP untuk melihat rapor anak yang sudah terbit, presensi dan pengumuman.">
    <a href="{{ route('orang-tua.create') }}" class="btn btn-primary">
        <span class="icon-[lucide--plus] size-4"></span> Tambah akun
    </a>
</x-page-header>

@include('layout._pesan')

<x-card judul="Buat akun dari data siswa" class="mb-6"
    keterangan="Satu akun untuk setiap nomor HP orang tua di data siswa. Kakak beradik dengan nomor yang sama masuk ke satu akun.">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1 text-sm">
            <div><span class="font-semibold tabular-nums">{{ $ringkasan['baru'] }}</span> akun baru, <span class="font-semibold tabular-nums">{{ $ringkasan['tautan'] }}</span> anak akan ditautkan.</div>
            @if ($ringkasan['tanpa_nomor']->isNotEmpty())
            <div class="text-warning">{{ $ringkasan['tanpa_nomor']->count() }} siswa dilewati karena nomor HP orang tuanya kosong atau tidak dikenal.
                <a href="{{ route('siswa.index', ['kurang' => 'telepon_ortu']) }}" class="link">Lihat siswanya</a>
            </div>
            @endif
        </div>
        @if ($ringkasan['baru'] > 0 || $ringkasan['tautan'] > 0)
        <form action="{{ route('orang-tua.buat_dari_siswa') }}" method="post" onsubmit="return confirm('Buat akun orang tua sekarang? Daftar password awal hanya bisa diunduh sekali.')">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm"><span class="icon-[lucide--user-plus] size-4"></span> Buat akun</button>
        </form>
        @endif
    </div>
</x-card>

<x-card :judul="$orangTua->total().' akun'" :padding="false">
    <x-slot:aksi>
        <form method="get" action="{{ route('orang-tua.index') }}">
            <input type="search" name="cari" value="{{ $cari }}" class="input input-sm w-60" placeholder="Cari nama, nomor HP atau anak" aria-label="Cari">
        </form>
    </x-slot:aksi>
    @if ($orangTua->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada akun orang tua.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Nomor HP</th>
                    <th>Anak</th>
                    <th>Login terakhir</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orangTua as $o)
                <tr>
                    <td class="font-medium">
                        {{ $o->nama }}
                        @unless ($o->aktif)<span class="badge badge-ghost badge-sm ml-1">Nonaktif</span>@endunless
                    </td>
                    <td class="tabular-nums">{{ $o->teleponTampil() }}</td>
                    <td class="text-sm">
                        @foreach ($o->anak as $a)
                        <div>{{ $a->nama }} <span class="text-base-content/50">{{ $a->kelas?->tingkat?->nama_tingkat }}-{{ $a->kelas?->nama_kelas }}{{ $a->isAktif() ? '' : ' · '.$a->namaStatus() }}</span></div>
                        @endforeach
                    </td>
                    <td class="text-sm">{{ \App\Support\WaktuSekolah::tampil($o->terakhir_login_at)?->format('d-m-Y H:i') ?? ($o->harus_ganti_password ? 'Belum pernah' : '-') }}</td>
                    <td class="text-right">
                        <a href="{{ route('orang-tua.edit', $o) }}" class="btn btn-ghost btn-sm"><span class="icon-[lucide--pencil] size-4"></span> Ubah</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4">{{ $orangTua->links() }}</div>
    @endif
</x-card>
<x-flash />
@endsection
