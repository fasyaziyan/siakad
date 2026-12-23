@extends('layout.master')
@section('title', 'Siakad | Kenaikan Kelas')
@section('content')
<x-page-header judul="Kenaikan Kelas" icon="icon-[lucide--trending-up]" :breadcrumb="['Nilai & rapor', 'Akhir Semester', 'Kenaikan Kelas']">
    <a href="{{ route('semester.index') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Akhir Semester
    </a>
</x-page-header>
@include('layout._pesan')
<x-card class="mb-6">
    <p>Kenaikan kelas memindahkan siswa ke kelas barunya di semester berjalan
        ({{ $semester->map(fn ($item) => $item->tahun_ajaran.' '.$item->semester)->implode(', ') }}).
        Lakukan setelah <a class="link link-primary" href="{{ route('semester.index') }}">Tutup semester</a> dan sebelum nilai semester baru diisi.
        Mulai dari tingkat tertinggi, supaya siswa yang baru naik tidak tercampur dengan siswa lama di kelas yang sama.</p>
    <p class="mt-2 text-sm text-base-content/60">Untuk kelas tingkat akhir, pilih Lulus sebagai tujuan. Siswa yang keluar atau pindah sekolah
        dicatat per siswa dari menu <a class="link" href="{{ route('siswa.index') }}">Siswa</a> (tombol Lulus/Keluar).</p>
    <form method="get" action="{{ route('semester.kenaikan') }}" class="mt-4 flex flex-wrap items-end gap-2">
        <x-field label="Kelas asal" class="w-60">
            <select class="select w-full" name="kelas">
                @foreach ($kelas as $item)
                <option value="{{ $item->id_kelas }}" @selected($asal?->id_kelas === $item->id_kelas)>{{ $item->tingkat?->nama_tingkat }} - {{ $item->nama_kelas }}</option>
                @endforeach
            </select>
        </x-field>
        <button type="submit" class="btn btn-primary btn-outline mb-1">Tampilkan</button>
    </form>
</x-card>
@if ($asal)
<x-card :judul="'Siswa '.$asal->tingkat?->nama_tingkat.' - '.$asal->nama_kelas">
    <form action="{{ route('semester.simpan_kenaikan') }}" method="post">
        @csrf
        <input type="hidden" name="kelas" value="{{ $asal->id_kelas }}">
        <div class="mb-4 flex flex-wrap items-start gap-x-6 gap-y-2">
            <x-field label="Naikkan semua ke">
                <div class="join">
                    <select class="select join-item w-52" id="tujuan_semua">
                        @foreach ($kelas as $item)
                        @if ($item->id_kelas !== $asal->id_kelas)
                        <option value="{{ $item->id_kelas }}">{{ $item->tingkat?->nama_tingkat }} - {{ $item->nama_kelas }}</option>
                        @endif
                        @endforeach
                        <option value="lulus">Lulus</option>
                    </select>
                    <button type="button" class="btn join-item" id="pakai_semua">Pakai untuk siswa yang naik</button>
                </div>
            </x-field>
            <x-field label="Tanggal lulus" bantuan="Hanya dipakai untuk siswa yang dipilih Lulus.">
                <input type="date" class="input w-52" name="tanggal_lulus" value="{{ old('tanggal_lulus', \App\Support\WaktuSekolah::hariIni()->format('Y-m-d')) }}">
            </x-field>
        </div>
        <div class="overflow-x-auto rounded-box border border-base-300">
            <table class="table">
                <thead class="bg-base-200">
                    <tr>
                        <th class="w-12">No</th>
                        <th>Nama</th>
                        <th>Kelas semester lalu</th>
                        <th class="w-72">Tujuan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswa as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="font-medium">{{ $item->siswa->nama }}</td>
                        <td>{{ $item->kelas_lalu ? $item->kelas_lalu->namaTingkat().' - '.$item->kelas_lalu->namaKelas() : '-' }}</td>
                        <td>
                            @if ($item->nilai_terisi > 0)
                            <span class="badge badge-ghost">Sudah punya nilai di semester ini</span>
                            @else
                            <select class="select select-sm w-full tujuan {{ $item->naik ? 'naik' : '' }}" name="tujuan[{{ $item->siswa->id_siswa }}]" aria-label="Tujuan {{ $item->siswa->nama }}">
                                <option value="tetap">Tetap di kelas ini</option>
                                @foreach ($kelas as $pilihan)
                                @if ($pilihan->id_kelas !== $asal->id_kelas)
                                <option value="{{ $pilihan->id_kelas }}">Naik ke {{ $pilihan->tingkat?->nama_tingkat }} - {{ $pilihan->nama_kelas }}</option>
                                @endif
                                @endforeach
                                <option value="lulus">Lulus</option>
                            </select>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-base-content/50">Tidak ada siswa di kelas ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($siswa->isNotEmpty())
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">Simpan kenaikan</button>
        </div>
        @endif
    </form>
</x-card>
@endif
@endsection
@section('script')
<script type="module">
    $('#pakai_semua').click(function () {
        $('select.tujuan.naik').val($('#tujuan_semua').val());
    });
</script>
@endsection
