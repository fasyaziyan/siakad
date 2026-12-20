@extends('layout.master')
@section('title', 'Siakad | Dashboard')
@section('content')
<x-page-header judul="Dashboard" icon="icon-[lucide--layout-dashboard]" keterangan="Ringkasan nilai kamu semester ini." />

<x-sambutan judul="Sistem Informasi Akademik E-Rapot">
    E-Rapot mengubah penilaian manual dari guru terhadap peserta didik menjadi penilaian digital.
</x-sambutan>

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
