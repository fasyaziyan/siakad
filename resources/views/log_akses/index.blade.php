@extends('layout.master')
@section('title', 'Siakad | Log Akses Data')
@section('content')
<x-page-header judul="Log Akses Data" icon="icon-[lucide--scroll-text]" :breadcrumb="['Pengaturan', 'Log Akses Data']"
    keterangan="Siapa melihat, mengubah, mencetak atau mengunduh data siswa. Isi data tidak dicatat, hanya kolom yang berubah. Log disimpan {{ $hari }} hari.">
    <a href="{{ route('log-akses.penyedia') }}" class="btn btn-outline btn-sm">Akses oleh penyedia</a>
</x-page-header>

@include('layout._pesan')

<x-card class="mb-6">
    <form method="get" action="{{ route('log-akses.index') }}" class="flex flex-wrap items-end gap-3">
        @if ($siswa)
        <input type="hidden" name="siswa" value="{{ $siswa->id_siswa }}">
        @endif
        <label>
            <span class="mb-1 block text-sm">Tindakan</span>
            <select name="aksi" class="select select-sm">
                <option value="">Semua</option>
                @foreach (\App\Models\LogAkses::AKSI as $kunci => $nama)
                <option value="{{ $kunci }}" @selected(($saring['aksi'] ?? '') === $kunci)>{{ $nama }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="mb-1 block text-sm">Oleh</span>
            <select name="peran" class="select select-sm">
                <option value="">Semua</option>
                @foreach (\App\Models\LogAkses::PERAN as $kunci => $nama)
                <option value="{{ $kunci }}" @selected(($saring['peran'] ?? '') === $kunci)>{{ $nama }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="mb-1 block text-sm">Dari</span>
            <input type="date" name="dari" value="{{ $saring['dari'] ?? '' }}" class="input input-sm">
        </label>
        <label>
            <span class="mb-1 block text-sm">Sampai</span>
            <input type="date" name="sampai" value="{{ $saring['sampai'] ?? '' }}" class="input input-sm">
        </label>
        <button type="submit" class="btn btn-primary btn-sm">Saring</button>
        <a href="{{ route('log-akses.index') }}" class="btn btn-ghost btn-sm">Hapus saringan</a>
    </form>
    @if ($siswa)
    <p class="mt-4 text-sm">Hanya akses ke data <span class="font-medium">{{ $siswa->nama }}</span>.</p>
    @endif
</x-card>

<x-card :padding="false">
    @if ($log->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada catatan.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Oleh</th>
                    <th>Tindakan</th>
                    <th>Data</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($log as $baris)
                <tr>
                    <td class="whitespace-nowrap text-sm">{{ \App\Support\WaktuSekolah::tampil($baris->created_at)?->format('d-m-Y H:i') }}</td>
                    <td class="text-sm">
                        {{ $baris->pelaku_nama }}
                        <div class="text-xs text-base-content/50">
                            {{ $baris->namaPeran() }}
                            @if ($baris->dibantu_pengelola) · dibantu pengelola siakad @endif
                        </div>
                    </td>
                    <td class="text-sm">{{ $baris->namaAksi() }}</td>
                    <td class="text-sm">
                        @if ($baris->subjek_tipe === 'siswa')
                            @if ($baris->siswa)
                            <a href="{{ route('log-akses.index', ['siswa' => $baris->subjek_id]) }}" class="link">{{ $baris->siswa->nama }}</a>
                            @else
                            <span class="text-base-content/50">Siswa sudah dihapus</span>
                            @endif
                        @elseif ($baris->subjek_tipe === 'kelas')
                            Kelas {{ $baris->kelas?->nama_kelas ?? '(sudah dihapus)' }}
                        @endif
                    </td>
                    <td class="text-sm text-base-content/70">
                        {{ $baris->keterangan }}
                        <div class="text-xs text-base-content/50">IP {{ $baris->ip }}</div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4">{{ $log->links() }}</div>
    @endif
</x-card>
@endsection
