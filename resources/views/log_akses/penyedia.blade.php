@extends('layout.master')
@section('title', 'Siakad | Akses oleh Penyedia')
@section('content')
<x-page-header judul="Akses oleh Penyedia" icon="icon-[lucide--scroll-text]" :breadcrumb="['Pengaturan', 'Log Akses Data', 'Akses oleh Penyedia']"
    keterangan="Kapan penyedia aplikasi masuk sebagai admin sekolah ini, mengekspor datanya, atau membuat password admin baru.">
    <a href="{{ route('log-akses.index') }}" class="btn btn-outline btn-sm">Kembali ke log akses</a>
</x-page-header>

<x-card :padding="false">
    @if ($log->isEmpty())
    <p class="px-6 py-10 text-center text-base-content/60">Belum ada catatan.</p>
    @else
    <div class="overflow-x-auto">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Tindakan</th>
                    <th>Akun admin</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($log as $baris)
                <tr>
                    <td class="whitespace-nowrap text-sm">{{ \App\Support\WaktuSekolah::tampil($baris->mulai_at ?? $baris->created_at)?->format('d-m-Y H:i') }}</td>
                    <td class="text-sm">{{ $baris->namaAksi() }}</td>
                    <td class="text-sm">{{ $baris->admin?->name }}</td>
                    <td class="text-sm text-base-content/70">
                        @if ($baris->alasan)
                        <div>Alasan: {{ $baris->alasan }}</div>
                        @endif
                        @if ($baris->aksi === \App\Models\LogPengelola::MASUK_ADMIN)
                        <div>{{ $baris->selesai_at ? 'Selesai '.\App\Support\WaktuSekolah::tampil($baris->selesai_at)->format('d-m-Y H:i') : 'Waktu selesai tidak tercatat' }}</div>
                        @elseif ($baris->keterangan)
                        <div>{{ $baris->keterangan }}</div>
                        @endif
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
