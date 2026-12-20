@extends('layout.master')
@section('title', 'Siakad | Dashboard')
@section('content')
<x-page-header judul="Dashboard" icon="icon-[lucide--layout-dashboard]" keterangan="Ringkasan nilai kamu semester ini." />

<x-sambutan judul="Sistem Informasi Akademik E-Rapot">
    E-Rapot mengubah penilaian manual dari guru terhadap peserta didik menjadi penilaian digital.
</x-sambutan>

@if ($presensi)
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-stat label="Hadir" :nilai="$presensi['hadir']" icon="icon-[lucide--circle-check]" warna="bg-success/10 text-success" />
    <x-stat label="Sakit" :nilai="$presensi['sakit']" icon="icon-[lucide--thermometer]" warna="bg-info/10 text-info" />
    <x-stat label="Izin" :nilai="$presensi['izin']" icon="icon-[lucide--mail]" warna="bg-warning/10 text-warning" />
    <x-stat label="Alpa" :nilai="$presensi['alpa']" icon="icon-[lucide--circle-x]" warna="bg-error/10 text-error" />
</div>
<p class="-mt-3 mb-6 text-sm text-base-content/60">Kehadiran semester ini. <a href="{{ route('presensi.siswa') }}" class="link">Lihat hari tidak hadir</a></p>
@endif

@if ($pengumuman !== null)
<div class="mb-6 grid gap-5 xl:grid-cols-3">
    <x-card judul="Pengumuman" :padding="false" class="xl:col-span-2">
        <x-slot:aksi><a href="{{ route('pengumuman.papan') }}" class="btn btn-ghost btn-sm">Semua</a></x-slot:aksi>
        @include('pengumuman._daftar')
    </x-card>
    <x-card judul="Agenda" :padding="false">
        @include('pengumuman._agenda')
    </x-card>
</div>
@endif

<x-card judul="Grafik Nilai Rata-Rata Mapel">
    <div class="h-80">
        <canvas id="myChart"></canvas>
    </div>
</x-card>
@endsection
@section('script')
<script type="module">
    const mapel = {!! $mapel !!};
    const nilai_rata = {!! $nilai_rata !!};
    new Chart(document.getElementById('myChart'), {
        type: 'bar',
        data: {
            labels: mapel,
            datasets: [{
                label: 'Nilai Rata-Rata',
                data: nilai_rata,
                backgroundColor: '#10b981',
                borderRadius: 8,
                maxBarThickness: 48,
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { type: 'linear', beginAtZero: true, grid: { color: '#f1f2f4' }, border: { display: false } },
                x: { grid: { display: false }, border: { display: false } }
            }
        }
    });
</script>
@endsection
