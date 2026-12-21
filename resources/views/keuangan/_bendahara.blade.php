{{-- Pilihan guru bendahara, hanya untuk admin. $guru null untuk bendahara sendiri; $bendahara daftar id_guru. --}}
@if ($guru !== null)
<form action="{{ route('keuangan.bendahara') }}" method="post" class="mt-6">
    @csrf
    <x-card judul="Bendahara" keterangan="Guru yang dicentang bisa membuka semua menu Keuangan: menerbitkan tagihan, mencatat pembayaran dan mencetak kuitansi. Mereka tidak mendapat akses admin lain." class="max-w-4xl">
        @if ($guru->isEmpty())
        <p class="text-base-content/60">Belum ada guru aktif.</p>
        @else
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($guru as $g)
            <label class="flex items-center gap-2">
                <input type="checkbox" class="checkbox checkbox-sm" name="bendahara[]" value="{{ $g->id_guru }}" @checked($bendahara->contains((string) $g->id_guru))>
                {{ $g->nama_guru }}
            </label>
            @endforeach
        </div>
        @endif
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">Simpan bendahara</button>
        </div>
    </x-card>
</form>
@endif
