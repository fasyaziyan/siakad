@extends('pengelola.layout')
@section('title', 'Sekolah')
@section('content')
<x-page-header judul="Sekolah" icon="icon-[lucide--school]" :breadcrumb="['Pengelola', 'Sekolah']">
    <a href="{{ route('pengelola.sekolah.create') }}" class="btn btn-primary">
        <span class="icon-[lucide--plus] size-4"></span> Tambah sekolah
    </a>
</x-page-header>

@include('pengelola._pesan')

@if ($backup === null || $backup['tanggal']->lt(now()->subHours(36)))
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--database-backup] size-5"></span>
    <span>
        {{ $backup === null ? 'Belum ada backup.' : 'Backup terakhir '.$backup['tanggal']->diffForHumans().'.' }}
        Pastikan cron <span class="font-mono">php artisan schedule:run</span> jalan di server, atau jalankan <span class="font-mono">php artisan siakad:backup</span>. Lihat docs/operasional.md.
    </span>
</div>
@endif

@if (! $luarAktif)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--cloud-off] size-5"></span>
    <span>Backup hanya ada di server ini. Atur penyimpanan luar (SIAKAD_BACKUP_S3_*) supaya backup tetap ada kalau servernya rusak. Lihat docs/operasional.md.</span>
</div>
@elseif ($luar === null || ! $luar['berhasil'] || $luar['tanggal']->lt(now()->subHours(36)))
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--cloud-alert] size-5"></span>
    <span>
        @if ($luar === null)
        Belum ada salinan backup di penyimpanan luar.
        @elseif (! $luar['berhasil'])
        Salinan ke penyimpanan luar gagal {{ $luar['tanggal']->diffForHumans() }}: {{ $luar['pesan'] }}
        @else
        Salinan terakhir ke penyimpanan luar {{ $luar['tanggal']->diffForHumans() }}.
        @endif
        Cek dengan <span class="font-mono">php artisan siakad:backup-luar --uji</span>.
    </span>
</div>
@endif

<div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3">
    <x-stat label="Sekolah aktif" :nilai="$sekolah->where('aktif', true)->count().' dari '.$sekolah->count()" icon="icon-[lucide--school]" />
    <x-stat label="Siswa aktif" :nilai="$pemakaian->sum('siswa')" icon="icon-[lucide--users]" warna="bg-info/10 text-info" />
    <x-stat label="Guru" :nilai="$pemakaian->sum('guru')" icon="icon-[lucide--contact-round]" warna="bg-success/10 text-success" />
    <x-stat label="Backup terakhir" :nilai="$backup ? \App\Support\WaktuSekolah::tampil($backup['tanggal'])->translatedFormat('j M H:i') : 'Belum ada'" icon="icon-[lucide--database-backup]" warna="bg-warning/10 text-warning" />
    <x-stat label="Salinan luar" :nilai="! $luarAktif ? 'Belum diatur' : ($luar && $luar['berhasil'] ? \App\Support\WaktuSekolah::tampil($luar['tanggal'])->translatedFormat('j M H:i') : ($luar ? 'Gagal' : 'Belum ada'))" icon="icon-[lucide--cloud-upload]" :warna="$luarAktif && $luar && $luar['berhasil'] ? 'bg-success/10 text-success' : 'bg-base-200 text-base-content/60'" />
    <a href="{{ route('pengelola.error') }}">
        <x-stat label="Error 24 jam" :nilai="$error" icon="icon-[lucide--bug]" :warna="$error ? 'bg-error/10 text-error' : 'bg-base-200 text-base-content/60'" />
    </a>
</div>

<x-card :padding="false">
    @if ($sekolah->isEmpty())
    <p class="p-6 text-base-content/60">Belum ada sekolah. Tambah sekolah pertama dengan tombol di atas.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Sekolah</th>
                    <th>Status</th>
                    <th>Langganan</th>
                    <th class="text-right">Admin</th>
                    <th class="text-right">Guru</th>
                    <th class="text-right">Siswa aktif</th>
                    <th class="text-right">Kelas</th>
                    <th class="text-right">Nilai terisi</th>
                    <th>Nilai terakhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sekolah as $s)
                @php($p = $pemakaian[$s->id])
                <tr>
                    <td>
                        <a href="{{ route('pengelola.sekolah.show', $s) }}" class="link link-hover font-medium">{{ $s->nama }}</a>
                        <div class="text-xs text-base-content/60">{{ $s->host() ?? $s->slug }} · {{ $s->namaJenjang() }} · {{ $s->namaNaungan() }}</div>
                    </td>
                    <td>
                        @if ($s->aktif)
                        <span class="badge badge-success badge-soft">Aktif</span>
                        @else
                        <span class="badge badge-error badge-soft">Dihentikan</span>
                        @endif
                    </td>
                    <td class="text-sm whitespace-nowrap">
                        @php($l = $s->langganan())
                        <span class="badge {{ $l->warna() }} badge-soft badge-sm">{{ $l->nama() }}</span>
                        @if ($l->sampai)
                        <div class="text-xs text-base-content/60">s.d. {{ $l->sampai->format('d-m-Y') }}</div>
                        @endif
                    </td>
                    <td class="text-right tabular-nums">{{ $p['admin'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['guru'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['siswa'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['kelas'] }}</td>
                    <td class="text-right tabular-nums">{{ $p['nilai'] }}</td>
                    <td class="text-sm text-base-content/70">{{ $p['nilai_terakhir']?->translatedFormat('j M Y') ?? 'Belum ada' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-card>
@endsection
