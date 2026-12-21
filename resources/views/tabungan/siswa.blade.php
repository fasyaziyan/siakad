@extends('layout.master')
@section('title', 'Siakad | Tabungan '.$siswa->nama)
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header :judul="'Tabungan '.$siswa->nama" icon="icon-[lucide--piggy-bank]" :breadcrumb="['Keuangan', 'Tabungan', 'Siswa']"
    :keterangan="'NISN '.$siswa->nisn.' · '.($siswa->kelas ? $siswa->kelas->tingkat?->nama_tingkat.' - '.$siswa->kelas->nama_kelas : 'tanpa kelas').($siswa->isAktif() ? '' : ' · '.$siswa->namaStatus())">
    @if ($siswa->kelas && $siswa->isAktif())
    <a href="{{ route('tabungan.kelas', $siswa->kelas) }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kelas</a>
    @endif
</x-page-header>

@include('layout._pesan')

@if (session('bukti'))
<div class="mb-6">
    <a href="{{ route('tabungan.bukti', session('bukti')) }}" target="_blank" class="btn btn-primary">
        <span class="icon-[lucide--printer] size-4"></span> Cetak bukti
    </a>
</div>
@endif

<div class="grid gap-6 xl:grid-cols-5">
    <x-card judul="Riwayat" :keterangan="'Saldo '.$rp($saldo)" :padding="false" class="xl:col-span-3">
        @if ($transaksi->isEmpty())
        <p class="px-6 py-10 text-center text-base-content/60">Belum ada transaksi tabungan.</p>
        @else
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Bukti</th>
                        <th>Jenis</th>
                        <th class="text-right">Jumlah</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transaksi as $t)
                    <tr @class(['opacity-60' => $t->batal()])>
                        <td class="whitespace-nowrap">
                            <div class="font-medium">{{ $t->nomor }}</div>
                            <div class="text-xs text-base-content/50">{{ $t->tanggal->format('d-m-Y') }} · {{ $t->oleh }}</div>
                            @if ($t->catatan)<div class="text-xs text-base-content/50">{{ $t->catatan }}</div>@endif
                            @if ($t->batal())<div class="text-xs text-error">Dibatalkan {{ $t->dibatalkan_oleh }}: {{ $t->alasan_batal }}</div>@endif
                        </td>
                        <td><span @class(['badge badge-soft badge-sm', 'badge-success' => $t->setor(), 'badge-warning' => ! $t->setor()])>{{ $t->namaJenis() }}</span></td>
                        <td class="text-right tabular-nums">{{ $t->setor() ? '' : '-' }}{{ $t->rupiah() }}</td>
                        <td class="text-right">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('tabungan.bukti', $t) }}" target="_blank" class="btn btn-ghost btn-sm"><span class="icon-[lucide--printer] size-4"></span> Bukti</a>
                                @unless ($t->batal())
                                <button type="button" class="btn btn-ghost btn-sm text-error" onclick="document.getElementById('batal-{{ $t->id }}').showModal()">
                                    <span class="icon-[lucide--undo-2] size-4"></span> Batalkan
                                </button>
                                <dialog id="batal-{{ $t->id }}" class="modal text-left">
                                    <div class="modal-box max-w-sm">
                                        <h3 class="font-semibold">Batalkan {{ strtolower($t->namaJenis()) }} {{ $t->nomor }}?</h3>
                                        <p class="mt-1 text-sm text-base-content/60">{{ $t->rupiah() }}, {{ $t->tanggal->format('d-m-Y') }}. Nomor bukti ini tidak dipakai lagi dan saldonya dihitung ulang.</p>
                                        <form method="post" action="{{ route('tabungan.batal', $t) }}" class="mt-4 space-y-2">
                                            @csrf
                                            <input type="text" name="alasan" maxlength="150" required class="input w-full" placeholder="Alasan, misalnya salah siswa" aria-label="Alasan membatalkan">
                                            <button class="btn btn-error w-full">Batalkan transaksi</button>
                                        </form>
                                    </div>
                                    <form method="dialog" class="modal-backdrop"><button>Tutup</button></form>
                                </dialog>
                                @endunless
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </x-card>

    <x-card judul="Catat transaksi" class="h-fit xl:col-span-2" :keterangan="'Saldo sekarang '.$rp($saldo)">
        <form method="post" action="{{ route('tabungan.catat', $siswa) }}" class="space-y-2">
            @csrf
            <x-field label="Jenis" name="jenis">
                <div class="flex gap-5 py-2">
                    @foreach (\App\Models\TabunganSiswa::JENIS as $kunci => $nama)
                    <label class="flex items-center gap-2">
                        <input type="radio" class="radio radio-sm radio-primary" name="jenis" value="{{ $kunci }}" @checked(old('jenis', $siswa->isAktif() ? 'setor' : 'tarik') === $kunci) @disabled($kunci === 'setor' && ! $siswa->isAktif())>
                        {{ $nama }}
                    </label>
                    @endforeach
                </div>
            </x-field>
            <x-input label="Jumlah" name="jumlah" inputmode="numeric" :value="old('jumlah')" placeholder="10.000" />
            <x-input type="date" label="Tanggal" name="tanggal" :value="old('tanggal', $hariIni)" :max="$hariIni" />
            <x-input label="Catatan" name="catatan" :value="old('catatan')" maxlength="255" placeholder="Misalnya titipan ibu" />
            <button type="submit" class="btn btn-primary mt-4 w-full">Simpan dan buat bukti</button>
        </form>
    </x-card>
</div>
@endsection
