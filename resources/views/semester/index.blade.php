@extends('layout.master')
@section('title', 'Siakad | Akhir Semester')
@section('content')
@php
    $nama = fn ($k) => $k === null ? null : 'Semester '.$k->semester.' '.$k->tahun_ajaran;
@endphp
<x-page-header judul="Akhir Semester" icon="icon-[lucide--flag]" :breadcrumb="['Nilai & rapor', 'Akhir Semester']"
    keterangan="Ikuti dari atas ke bawah. Langkah berikutnya terbuka setelah langkah sebelumnya selesai.">
    @if ($semester)
    <span class="badge badge-primary badge-soft badge-lg">{{ $nama($semester) }}</span>
    <a href="{{ route('rapor_kelas.index') }}" class="btn btn-ghost btn-sm">Rapor semester lain</a>
    @if ($semester->semester !== 'Genap')
    <a href="{{ route('semester.kenaikan') }}" class="btn btn-ghost btn-sm">Kenaikan kelas</a>
    @endif
    @endif
</x-page-header>
@include('layout._pesan')

@if (! $semester)
<x-card class="max-w-4xl">
    <p class="text-base-content/70">Belum ada kelas yang memakai semester. Selesaikan dulu <a class="link link-primary" href="{{ route('persiapan.index') }}">Persiapan Sekolah</a>.</p>
</x-card>
@else
@if ($berjalan->count() > 1)
<div role="alert" class="alert alert-warning alert-soft mb-6 max-w-4xl items-start">
    <span class="icon-[lucide--triangle-alert] size-5"></span>
    <span>Kelas memakai lebih dari satu semester: {{ $berjalan->map($nama)->implode(' dan ') }}. Tutup {{ $nama($semester) }} ke semester yang sama supaya seluruh sekolah memakai satu semester.</span>
</div>
@endif
@if (! $adaNilai)
<div role="alert" class="alert alert-info alert-soft mb-6 max-w-4xl items-start">
    <span class="icon-[lucide--info] size-5"></span>
    <span>{{ $nama($semester) }} belum punya nilai. Halaman ini dipakai saat semester hampir selesai.</span>
</div>
@endif

<ol class="max-w-4xl space-y-3">
    <x-langkah nomor="1" judul="Input nilai ditutup" :selesai="$selesai[1]"
        :keterangan="$inputTerbuka
            ? 'Guru masih bisa mengubah nilai sampai '.\App\Models\PenerbitanRapor::tanggalIndonesia(\Illuminate\Support\Carbon::parse($inputTerbuka->tanggal_selesai)).'. Tutup sekarang, atau tunggu jadwalnya selesai.'
            : 'Guru tidak bisa mengubah nilai lagi.'.($jadwalTerakhir ? ' Jadwal terakhir selesai '.\App\Models\PenerbitanRapor::tanggalIndonesia(\Illuminate\Support\Carbon::parse($jadwalTerakhir->tanggal_selesai)).'.' : '')">
        <x-slot:aksi>
            @if ($inputTerbuka)
            <a href="{{ route('nilai.jadwal') }}" class="btn btn-ghost btn-sm">Lihat jadwal</a>
            <form method="post" action="{{ route('semester.tutup_input') }}" onsubmit="return confirm('Tutup input nilai sekarang? Guru tidak bisa mengubah nilai sampai ada jadwal baru.')">
                @csrf
                <button class="btn btn-primary btn-sm">Tutup input nilai</button>
            </form>
            @else
            <a href="{{ route('nilai.jadwal') }}" class="btn btn-ghost btn-sm" title="Buat jadwal baru">Buka lagi</a>
            @endif
        </x-slot:aksi>
    </x-langkah>

    <x-langkah nomor="2" judul="Periksa dan terbitkan rapor" :selesai="$selesai[2]" :terbuka="$terbuka[2]"
        keterangan="Siswa dan orang tua bisa membuka rapor setelah kelasnya diterbitkan.">
        <x-slot:aksi>
            <span class="text-sm text-base-content/60">{{ $terbit }} dari {{ $jumlahKelas }} kelas terbit</span>
        </x-slot:aksi>
        <div class="overflow-x-auto rounded-box border border-base-300">
            <table class="table">
                <thead class="bg-base-200">
                    <tr>
                        <th>Kelas</th>
                        <th>Rapor lengkap</th>
                        <th>Status</th>
                        <th class="text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kelas as $baris)
                    @php
                        $namaKelas = trim($baris->kelas->tingkat?->nama_tingkat.' '.$baris->kelas->nama_kelas);
                    @endphp
                    <tr>
                        <td class="font-medium whitespace-nowrap">{{ $namaKelas }}</td>
                        <td class="whitespace-nowrap tabular-nums">
                            <a class="link link-hover" href="{{ route('rapor_kelas.show', ['kelas' => $baris->kelas->id_kelas, 'kuri' => $semester->id_kuri, 'dari' => 'semester']) }}">{{ $baris->lengkap }} dari {{ $baris->siswa }}</a>
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($baris->siswa === 0)
                            <span class="text-base-content/60">Tidak ada siswa</span>
                            @elseif ($baris->terbit)
                            <span class="badge badge-success badge-soft">Terbit</span>
                            <span class="text-sm text-base-content/60">{{ $baris->terbit->tanggalRapor() }}</span>
                            @else
                            <span class="badge badge-ghost">Belum terbit</span>
                            @endif
                        </td>
                        <td>
                            @if ($baris->siswa > 0)
                            <div class="flex items-center justify-end gap-2">
                                @if ($baris->terbit)
                                <form method="post" action="{{ route('rapor_kelas.batalkan') }}" onsubmit="return confirm('Batalkan penerbitan rapor {{ e(addslashes($namaKelas)) }}? Siswa tidak bisa membukanya lagi.')">
                                    @csrf
                                    <input type="hidden" name="dari" value="semester">
                                    <input type="hidden" name="id_kelas" value="{{ $baris->kelas->id_kelas }}">
                                    <input type="hidden" name="id_kuri" value="{{ $semester->id_kuri }}">
                                    <button class="btn btn-ghost btn-sm whitespace-nowrap">Batalkan penerbitan</button>
                                </form>
                                @else
                                @if ($baris->lengkap < $baris->siswa)
                                <a href="{{ route('rapor_kelas.show', ['kelas' => $baris->kelas->id_kelas, 'kuri' => $semester->id_kuri, 'dari' => 'semester']) }}" class="btn btn-ghost btn-sm whitespace-nowrap">Lihat yang kurang</a>
                                @endif
                                <form method="post" action="{{ route('rapor_kelas.terbitkan') }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="dari" value="semester">
                                    <input type="hidden" name="id_kelas" value="{{ $baris->kelas->id_kelas }}">
                                    <input type="hidden" name="id_kuri" value="{{ $semester->id_kuri }}">
                                    <input type="date" name="tanggal" class="input input-sm w-36" value="{{ \App\Support\WaktuSekolah::hariIni()->toDateString() }}" aria-label="Tanggal rapor {{ $namaKelas }}" required>
                                    <button class="btn btn-primary btn-sm">Terbitkan</button>
                                </form>
                                @endif
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="py-6 text-center text-base-content/60">Belum ada kelas di semester ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (! $selesai[2] && ! $lewati)
        <p class="mt-3 text-sm text-base-content/60">Sekolah tidak membagikan rapor lewat Siakad?
            <a class="link" href="{{ route('semester.index', ['lewati' => 1]) }}">Lanjut tanpa menerbitkan semua rapor</a>.</p>
        @endif
    </x-langkah>

    <x-langkah nomor="3" judul="Siapkan semester berikutnya" :selesai="$selesai[3]" :terbuka="$terbuka[3] || $selesai[3]"
        :keterangan="match (true) {
            $selesai[3] => $nama($tujuan->first()).' siap dipakai.',
            $berikutnya !== null => 'Semester '.$berikutnya['semester'].' '.$berikutnya['tahun_ajaran'].' belum ada. Siakad membuatnya dari sini, tanpa membuka menu lain.',
            default => 'Buat semester berikutnya di Pengaturan, Tahun Ajaran.',
        }">
        <x-slot:aksi>
            @if (! $selesai[3] && $berikutnya !== null)
            <form method="post" action="{{ route('semester.siapkan') }}">
                @csrf
                <input type="hidden" name="asal" value="{{ $semester->id_kuri }}">
                @if ($lewati)
                <input type="hidden" name="lewati" value="1">
                @endif
                <button class="btn btn-primary btn-sm">Buat {{ $berikutnya['semester'] }} {{ $berikutnya['tahun_ajaran'] }}</button>
            </form>
            @elseif (! $selesai[3])
            <a href="{{ route('kurikulum.create') }}" class="btn btn-primary btn-sm">Tambah tahun ajaran</a>
            @endif
        </x-slot:aksi>
    </x-langkah>

    <x-langkah nomor="4" judul="Tutup semester" :terbuka="$terbuka[4]"
        :keterangan="'Semua rapor dikunci, lalu semua kelas pindah ke '.($selesai[3] ? $nama($tujuan->first()) : 'semester berikutnya').'.'">
        <form action="{{ route('semester.tutup') }}" method="post">
            @csrf
            <input type="hidden" name="asal" value="{{ $semester->id_kuri }}">
            <p class="text-sm text-base-content/70">Setelah ditutup, nilai dan catatan wali tidak bisa diubah lagi, dan siswa tetap di kelasnya. Kalau ada yang salah, admin bisa membuka kunci rapor per siswa.</p>
            @if ($terbit < $jumlahKelas)
            <p class="mt-2 text-sm text-warning-content/80">{{ $jumlahKelas - $terbit }} kelas belum diterbitkan rapornya. Rapor itu tetap bisa diterbitkan sesudahnya lewat Rapor semester lain.</p>
            @endif
            @if ($tujuan->count() > 1)
            <x-select label="Pindah ke semester" name="tujuan" class="mt-3 max-w-xs">
                @foreach ($tujuan as $item)
                <option value="{{ $item->id_kuri }}">{{ $item->tahun_ajaran }} {{ $item->semester }}</option>
                @endforeach
            </x-select>
            @else
            <input type="hidden" name="tujuan" value="{{ $tujuan->first()?->id_kuri }}">
            @endif
            <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" class="checkbox checkbox-sm checkbox-primary mt-0.5" name="konfirmasi" value="1" required>
                    <span>Saya sudah memastikan semua nilai dan catatan semester ini lengkap.</span>
                </label>
                <button type="submit" class="btn btn-error btn-sm">
                    <span class="icon-[lucide--lock] size-4"></span> Tutup semester
                </button>
            </div>
        </form>
    </x-langkah>

    @if ($semester->semester === 'Genap')
    <x-langkah nomor="5" judul="Kenaikan kelas dan kelulusan" :terbuka="false"
        keterangan="Pindahkan siswa ke kelas barunya dan catat yang lulus, setelah semester ditutup." />
    @endif
</ol>
@endif
@endsection
