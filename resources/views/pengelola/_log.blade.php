{{-- Tabel log_pengelola. $denganSekolah menambah kolom sekolah (halaman Log). --}}
<div class="overflow-x-auto">
    <table class="table table-sm">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pengelola</th>
                @if ($denganSekolah ?? false)
                <th>Sekolah</th>
                @endif
                <th>Tindakan</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($log as $baris)
            <tr>
                <td class="whitespace-nowrap text-sm">{{ \App\Support\WaktuSekolah::tampil($baris->created_at)?->format('d-m-Y H:i') }}</td>
                <td class="text-sm">{{ $baris->pengelola?->nama ?? 'Akun dihapus' }}</td>
                @if ($denganSekolah ?? false)
                <td class="text-sm">{{ $baris->sekolah?->nama ?? '' }}</td>
                @endif
                <td class="text-sm">{{ $baris->namaAksi() }}</td>
                <td class="text-sm text-base-content/70">
                    @if ($baris->admin)
                    <div>Admin: {{ $baris->admin->name }} ({{ $baris->admin->email }})</div>
                    @endif
                    @if ($baris->alasan)
                    <div>Alasan: {{ $baris->alasan }}</div>
                    @endif
                    @if ($baris->keterangan)
                    <div>{{ $baris->keterangan }}</div>
                    @endif
                    @if ($baris->aksi === \App\Models\LogPengelola::MASUK_ADMIN)
                    <div>
                        @if ($baris->mulai_at === null)
                        Tautan tidak dipakai
                        @else
                        Masuk {{ \App\Support\WaktuSekolah::tampil($baris->mulai_at)->format('H:i') }}, {{ $baris->selesai_at ? 'selesai '.\App\Support\WaktuSekolah::tampil($baris->selesai_at)->format('d-m-Y H:i') : 'belum ditutup dengan Selesai' }}
                        @endif
                    </div>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-base-content/60">Belum ada catatan.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
