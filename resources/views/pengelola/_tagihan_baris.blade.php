{{-- Satu baris tagihan di halaman pengelola. $denganSekolah menambah kolom sekolah. --}}
<tr>
    <td class="font-mono text-sm whitespace-nowrap">{{ $t->nomor }}</td>
    @if ($denganSekolah ?? false)
    <td class="text-sm">
        @if ($t->sekolah)
        <a href="{{ route('pengelola.sekolah.show', $t->sekolah) }}" class="link link-hover">{{ $t->nama_sekolah }}</a>
        @else
        {{ $t->nama_sekolah }} <span class="text-xs text-base-content/50">(data dihapus)</span>
        @endif
    </td>
    @endif
    <td class="text-sm">
        {{ $t->keterangan }}
        @if ($t->periode_mulai && $t->periode_sampai)
        <div class="text-xs text-base-content/50">{{ $t->periode_mulai->format('d-m-Y') }} sampai {{ $t->periode_sampai->format('d-m-Y') }}</div>
        @endif
    </td>
    <td class="text-right tabular-nums whitespace-nowrap">{{ $t->rupiah() }}</td>
    <td class="text-sm whitespace-nowrap">{{ $t->jatuh_tempo?->format('d-m-Y') ?? '-' }}</td>
    <td class="text-sm">
        <span @class(['badge badge-soft badge-sm', 'badge-success' => $t->status === 'lunas', 'badge-error' => $t->terlambat(), 'badge-warning' => $t->status === 'belum' && ! $t->terlambat(), 'badge-ghost' => $t->status === 'batal'])>{{ $t->namaStatus() }}</span>
        @if ($t->dibayar_pada)
        <div class="text-xs text-base-content/50">{{ $t->dibayar_pada->format('d-m-Y') }} · {{ $t->cara_bayar }}</div>
        @endif
    </td>
    <td>
        <div class="flex flex-wrap justify-end gap-1">
            <a href="{{ route('pengelola.tagihan.cetak', $t) }}" target="_blank" class="btn btn-ghost btn-xs">Cetak</a>
            @if ($t->status === 'belum')
            <details class="dropdown dropdown-end">
                <summary class="btn btn-ghost btn-xs">Lunas</summary>
                <form action="{{ route('pengelola.tagihan.lunas', $t) }}" method="post" class="dropdown-content z-10 mt-1 grid w-72 gap-2 rounded-box border border-base-300 bg-base-100 p-4 shadow">
                    @csrf
                    <label class="text-sm">Tanggal bayar
                        <input type="date" name="dibayar_pada" value="{{ \App\Support\WaktuSekolah::hariIni()->toDateString() }}" max="{{ \App\Support\WaktuSekolah::hariIni()->toDateString() }}" class="input input-sm w-full" required>
                    </label>
                    <label class="text-sm">Cara bayar
                        <input type="text" name="cara_bayar" class="input input-sm w-full" placeholder="Transfer BCA, QRIS, tunai" required>
                    </label>
                    @if ($t->periode_sampai)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="perpanjang" value="1" class="checkbox checkbox-sm" checked>
                        Perpanjang langganan sampai {{ $t->periode_sampai->format('d-m-Y') }}
                    </label>
                    @endif
                    <button type="submit" class="btn btn-success btn-sm">Tandai lunas</button>
                </form>
            </details>
            <form action="{{ route('pengelola.tagihan.batal', $t) }}" method="post" onsubmit="return confirm('Batalkan tagihan {{ $t->nomor }}?')">
                @csrf
                <button type="submit" class="btn btn-ghost btn-xs text-error">Batal</button>
            </form>
            @endif
        </div>
    </td>
</tr>
