@extends('layout.master')
@section('title', 'Siakad | Keuangan '.$siswa->nama)
@section('content')
@php($rp = fn ($n) => \App\Support\Rupiah::format((int) $n))
<x-page-header :judul="$siswa->nama" icon="icon-[lucide--wallet]" :breadcrumb="['Keuangan', 'Siswa']"
    :keterangan="'NISN '.$siswa->nisn.' · '.($siswa->kelas ? $siswa->kelas->tingkat?->nama_tingkat.' - '.$siswa->kelas->nama_kelas : 'tanpa kelas').($siswa->isAktif() ? '' : ' · '.$siswa->namaStatus())">
    @include('keuangan._whatsapp', ['s' => $siswa, 'w' => $wa])
    @if ($siswa->kelas && $siswa->isAktif())
    <a href="{{ route('keuangan.kelas', $siswa->kelas) }}" class="btn btn-ghost"><span class="icon-[lucide--arrow-left] size-4"></span> Kelas</a>
    @endif
</x-page-header>

@include('layout._pesan')

@if (session('kuitansi'))
<div class="mb-6">
    <a href="{{ route('keuangan.kuitansi', session('kuitansi')) }}" target="_blank" class="btn btn-primary">
        <span class="icon-[lucide--printer] size-4"></span> Cetak kuitansi
    </a>
</div>
@endif

<div class="grid gap-6 xl:grid-cols-5">
    <div class="space-y-6 xl:col-span-3">
        <x-card judul="Tagihan" :keterangan="'Sisa '.$rp($terbuka->sum(fn ($t) => $t->sisa()))" :padding="false">
            @if ($tagihan->isEmpty())
            <p class="px-6 py-10 text-center text-base-content/60">Siswa ini belum punya tagihan.</p>
            @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tagihan</th>
                            <th class="text-right">Harus dibayar</th>
                            <th class="text-right">Dibayar</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tagihan as $t)
                        <tr @class(['opacity-60' => $t->batal()])>
                            <td>
                                <div class="font-medium">{{ $t->nama }}</div>
                                <div class="text-xs text-base-content/50">
                                    @if ($t->jatuh_tempo) Jatuh tempo {{ $t->jatuh_tempo->format('d-m-Y') }} @endif
                                    @if ($t->potongan > 0) · Nominal {{ $rp($t->nominal) }}, potongan {{ $rp($t->potongan) }}@if ($t->keterangan_potongan) ({{ $t->keterangan_potongan }})@endif @endif
                                    @if ($t->batal()) · Dibatalkan: {{ $t->alasan_batal }} @endif
                                </div>
                            </td>
                            <td class="text-right tabular-nums">{{ $rp($t->harusDibayar()) }}</td>
                            <td class="text-right tabular-nums">{{ $rp($t->dibayar) }}</td>
                            <td>
                                <span @class(['badge badge-soft badge-sm whitespace-nowrap',
                                    'badge-success' => $t->status() === 'lunas',
                                    'badge-info' => $t->status() === 'sebagian',
                                    'badge-warning' => $t->status() === 'belum' && $t->lewatJatuhTempo(),
                                    'badge-ghost' => in_array($t->status(), ['batal']) || ($t->status() === 'belum' && ! $t->lewatJatuhTempo()),
                                ])>{{ $t->lewatJatuhTempo() && $t->status() === 'belum' ? 'Lewat jatuh tempo' : $t->namaStatus() }}</span>
                            </td>
                            <td class="text-right">
                                @unless ($t->batal())
                                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('ubah-{{ $t->id }}').showModal()">
                                    <span class="icon-[lucide--pencil] size-4"></span> Ubah
                                </button>
                                <dialog id="ubah-{{ $t->id }}" class="modal text-left">
                                    <div class="modal-box max-w-sm">
                                        <h3 class="font-semibold">{{ $t->nama }}</h3>
                                        <p class="text-sm text-base-content/60">Nominal {{ $rp($t->nominal) }}, sudah dibayar {{ $rp($t->dibayar) }}</p>
                                        <form method="post" action="{{ route('keuangan.potongan', $t) }}" class="mt-4 space-y-2">
                                            @csrf
                                            <div class="text-sm font-medium">Potongan atau beasiswa</div>
                                            <input type="text" inputmode="numeric" name="potongan" value="{{ $t->potongan ?: '' }}" class="input w-full" placeholder="0" aria-label="Potongan">
                                            <input type="text" name="keterangan_potongan" value="{{ $t->keterangan_potongan }}" maxlength="150" class="input w-full" placeholder="Keterangan, misalnya beasiswa yatim" aria-label="Keterangan potongan">
                                            <button class="btn btn-primary w-full">Simpan potongan</button>
                                        </form>
                                        @if ($t->dibayar === 0)
                                        <form method="post" action="{{ route('keuangan.batal_tagihan', $t) }}" class="mt-6 space-y-2 border-t border-base-300 pt-4">
                                            @csrf
                                            <div class="text-sm font-medium">Batalkan tagihan</div>
                                            <input type="text" name="alasan" maxlength="150" required class="input w-full" placeholder="Alasan, misalnya salah terbit" aria-label="Alasan membatalkan">
                                            <button class="btn btn-error btn-outline w-full">Batalkan tagihan</button>
                                        </form>
                                        @endif
                                    </div>
                                    <form method="dialog" class="modal-backdrop"><button>Tutup</button></form>
                                </dialog>
                                @endunless
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </x-card>

        <x-card judul="Riwayat pembayaran" :padding="false">
            @if ($pembayaran->isEmpty())
            <p class="px-6 py-10 text-center text-base-content/60">Belum ada pembayaran.</p>
            @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kuitansi</th>
                            <th>Untuk</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pembayaran as $p)
                        <tr @class(['opacity-60' => $p->batal()])>
                            <td class="whitespace-nowrap">
                                <div class="font-medium">{{ $p->nomor }}</div>
                                <div class="text-xs text-base-content/50">{{ $p->tanggal->format('d-m-Y') }} · {{ $p->namaCara() }}</div>
                            </td>
                            <td class="text-sm">
                                {{ $p->rincian->map(fn ($r) => $r->tagihan?->nama)->filter()->join(', ') }}
                                @if ($p->catatan)<div class="text-xs text-base-content/50">{{ $p->catatan }}</div>@endif
                                @if ($p->batal())<div class="text-xs text-error">Dibatalkan {{ $p->dibatalkan_oleh }}: {{ $p->alasan_batal }}</div>@endif
                            </td>
                            <td class="text-right tabular-nums">{{ $p->rupiah() }}</td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('keuangan.kuitansi', $p) }}" target="_blank" class="btn btn-ghost btn-sm"><span class="icon-[lucide--printer] size-4"></span> Kuitansi</a>
                                    @unless ($p->batal())
                                    <button type="button" class="btn btn-ghost btn-sm text-error" onclick="document.getElementById('batal-{{ $p->id }}').showModal()">
                                        <span class="icon-[lucide--undo-2] size-4"></span> Batalkan
                                    </button>
                                    <dialog id="batal-{{ $p->id }}" class="modal text-left">
                                        <div class="modal-box max-w-sm">
                                            <h3 class="font-semibold">Batalkan pembayaran {{ $p->nomor }}?</h3>
                                            <p class="mt-1 text-sm text-base-content/60">{{ $p->rupiah() }}, {{ $p->tanggal->format('d-m-Y') }}. Nomor kuitansi ini tidak dipakai lagi dan sisa tagihannya kembali.</p>
                                            <form method="post" action="{{ route('keuangan.batal_pembayaran', $p) }}" class="mt-4 space-y-2">
                                                @csrf
                                                <input type="text" name="alasan" maxlength="150" required class="input w-full" placeholder="Alasan, misalnya salah siswa" aria-label="Alasan membatalkan pembayaran">
                                                <button class="btn btn-error w-full">Batalkan pembayaran</button>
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
    </div>

    <x-card judul="Catat pembayaran" class="h-fit xl:col-span-2" keterangan="Isi jumlah yang dibayar per tagihan. Boleh sebagian (dicicil).">
        @if ($terbuka->isEmpty())
        <p class="text-base-content/60">Tidak ada tagihan yang perlu dibayar.</p>
        @else
        <form method="post" action="{{ route('keuangan.bayar', $siswa) }}" class="space-y-4">
            @csrf
            <div class="divide-y divide-base-300">
                @foreach ($terbuka as $t)
                <label class="flex items-center justify-between gap-3 py-2">
                    <span>
                        <span class="block text-sm font-medium">{{ $t->nama }}</span>
                        <span class="block text-xs text-base-content/60">Sisa {{ $rp($t->sisa()) }}</span>
                        @error('jumlah.'.$t->id)<span class="block text-xs text-error">{{ $message }}</span>@enderror
                    </span>
                    <input type="text" inputmode="numeric" name="jumlah[{{ $t->id }}]" value="{{ old('jumlah.'.$t->id) }}" placeholder="{{ number_format($t->sisa(), 0, ',', '.') }}"
                        data-sisa="{{ $t->sisa() }}" @class(['input input-sm w-36 text-right', 'input-error' => $errors->has('jumlah.'.$t->id)]) aria-label="Jumlah untuk {{ $t->nama }}">
                </label>
                @endforeach
            </div>
            <button type="button" class="btn btn-ghost btn-sm" onclick="this.form.querySelectorAll('[data-sisa]').forEach(i => i.value = Number(i.dataset.sisa).toLocaleString('id-ID'))">
                <span class="icon-[lucide--check-check] size-4"></span> Isi semua lunas
            </button>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-input type="date" label="Tanggal bayar" name="tanggal" :value="old('tanggal', $hariIni)" :max="$hariIni" />
                <x-select label="Cara bayar" name="cara">
                    @foreach (\App\Models\PembayaranSiswa::CARA as $kunci => $nama)
                    <option value="{{ $kunci }}" @selected(old('cara', 'tunai') === $kunci)>{{ $nama }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-input label="Catatan" name="catatan" :value="old('catatan')" maxlength="255" placeholder="Misalnya dibayar oleh ibu" />
            <button type="submit" class="btn btn-primary w-full">Simpan dan buat kuitansi</button>
        </form>
        @endif
    </x-card>
</div>
@endsection
