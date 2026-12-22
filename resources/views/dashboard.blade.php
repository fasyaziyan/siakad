@extends('layout.master')
@section('title', 'Siakad | Dashboard')
@section('content')
<x-page-header judul="Dashboard" icon="icon-[lucide--layout-dashboard]" keterangan="Ringkasan data sekolah hari ini." />

<x-sambutan judul="Sistem Informasi Akademik E-Rapot">
    E-Rapot mengubah penilaian manual dari guru terhadap peserta didik menjadi penilaian digital.
</x-sambutan>

@if ($persiapan && $persiapan['selesai'] < $persiapan['total'])
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--list-checks] size-5"></span>
    <span>Persiapan sekolah: {{ $persiapan['selesai'] }} dari {{ $persiapan['total'] }} langkah selesai.</span>
    <a href="{{ route('persiapan.index') }}" class="btn btn-sm btn-primary">Lanjutkan persiapan</a>
</div>
@endif

@if (Auth::guard('guru')->check() && $jadwal->isNotEmpty())
<div class="mb-6 space-y-3">
    @foreach ($jadwal as $data)
    <div role="alert" class="alert alert-warning alert-soft items-start">
        <span class="icon-[lucide--calendar-clock] size-5"></span>
        <div>
            <h3 class="font-semibold">{{ $data->judul }}</h3>
            <p class="text-sm">{{ $data->keterangan }}</p>
            {{-- Tanggal jadwal disimpan dalam jam sekolah, jadi cukup diformat. --}}
            <p class="mt-1 text-sm">Dibuka <b>{{ \Illuminate\Support\Carbon::parse($data->tanggal_mulai)->locale('id')->translatedFormat('j F Y, H.i') }}</b> sampai <b>{{ \Illuminate\Support\Carbon::parse($data->tanggal_selesai)->locale('id')->translatedFormat('j F Y, H.i') }}</b></p>
        </div>
    </div>
    @endforeach
</div>
@endif

@if (isset($pengumuman))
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

<div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Jumlah Siswa" :nilai="$siswa" icon="icon-[lucide--users-round]" warna="bg-emerald-100 text-emerald-700" />
    <x-stat label="Jumlah Guru" :nilai="$guru" icon="icon-[lucide--contact-round]" warna="bg-sky-100 text-sky-700" />
    <x-stat label="Jumlah Mapel" :nilai="$mapel" icon="icon-[lucide--book-open]" warna="bg-amber-100 text-amber-700" />
    <x-stat label="Jumlah Kelas" :nilai="$kelas" icon="icon-[lucide--school]" warna="bg-violet-100 text-violet-700" />
</div>

<div class="grid gap-5 xl:grid-cols-5">
    <x-card judul="Grafik Siswa Setiap Kelas" class="xl:col-span-3">
        <div class="h-72">
            <canvas id="myChart"></canvas>
        </div>
    </x-card>
    <x-card judul="Siswa Perlu Perhatian" keterangan="Nilai di bawah kriteria atau alpa {{ \App\Http\Controllers\HomeController::ALPA_PERHATIAN }} hari lebih, semester berjalan{{ Auth::guard('guru')->check() ? '. Kelas yang kamu walikan (semua mapel) atau ajar (mapelmu saja)' : '' }}" class="xl:col-span-2">
        <x-slot:aksi>
            <select class="select select-sm w-40" name="id_kelas" aria-label="Pilih kelas">
                <option selected disabled>{{ $data_kelas->isEmpty() && Auth::guard('guru')->check() ? 'Belum ada kelasmu' : 'Pilih Kelas' }}</option>
                @foreach ($data_kelas as $data)
                <option value="{{ $data->id_kelas }}" {{ old('id_kelas') == $data->id_kelas ? 'selected' : ''}}>
                    {{ $data->tingkat->nama_tingkat }} - {{ $data->nama_kelas }}</option>
                @endforeach
            </select>
        </x-slot:aksi>
        <table class="table" id="mytable">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th class="text-center">Di bawah kriteria</th>
                    <th class="text-center">Alpa</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </x-card>
</div>
@endsection
@section('script')
<script type="module">
    const list_kelas = {!! $list_kelas !!};
    const siswa_kelas_count = {!! $siswa_kelas_count !!};

    new Chart(document.getElementById('myChart'), {
        type: 'bar',
        data: {
            labels: list_kelas.map(item => item.nama_tingkat + '-' + item.nama_kelas),
            datasets: [{
                label: 'Jumlah Siswa',
                backgroundColor: ['#10b981', '#34d399', '#0ea5e9', '#f59e0b', '#8b5cf6', '#14b8a6', '#f43f5e'],
                borderRadius: 8,
                maxBarThickness: 56,
                data: siswa_kelas_count
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f2f4' }, border: { display: false } },
                x: { grid: { display: false }, border: { display: false } }
            }
        },
    });

    const opsi = {
        lengthChange: false,
        searching: false,
        ordering: false,
        pageLength: 5,
        language: { emptyTable: 'Pilih kelas untuk melihat siswa yang perlu perhatian' },
        columnDefs: [
            { targets: [1, 2], className: 'text-center tabular-nums' },
        ],
    };
    let table = $('#mytable').DataTable(opsi);
    const teks = (isi) => $('<div>').text(isi).html().replace(/"/g, '&quot;');

    $('select[name="id_kelas"]').on('change', function () {
        $.ajax({
            url: '{{ route('perhatian') }}',
            type: 'GET',
            data: { id_kelas: $(this).val() },
            success: function (data) {
                table.destroy();
                table = $('#mytable').DataTable({ ...opsi, language: { emptyTable: 'Tidak ada siswa yang perlu perhatian di kelas ini' } });
                $.each(data, function (_, baris) {
                    table.row.add([
                        teks(baris.nama),
                        baris.di_bawah > 0 ? `<span class="badge badge-warning badge-soft" title="${teks(baris.mapel)}">${baris.di_bawah} mapel</span>` : '-',
                        baris.alpa > 0 ? baris.alpa + ' hari' : '-',
                    ]);
                });
                table.draw();
            }
        });
    });
</script>
@endsection
