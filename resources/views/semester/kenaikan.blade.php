@extends('layout.master')
@section('title', 'Siakad | Kenaikan Kelas')
@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi mdi-stairs menu-icon"></i>
        </span> Kenaikan Kelas
    </h3>
</div>
@include('layout._pesan')
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <p>Kenaikan kelas memindahkan siswa ke kelas barunya di semester berjalan
                (@foreach ($semester as $item){{ $item->tahun_ajaran }} {{ $item->semester }}@if (! $loop->last), @endif @endforeach).
                Lakukan setelah <a href="{{ route('semester.index') }}">Tutup semester</a> dan sebelum nilai semester baru diisi.
                Mulai dari tingkat tertinggi, supaya siswa yang baru naik tidak tercampur dengan siswa lama di kelas yang sama.</p>
            <p class="text-muted">Untuk kelas tingkat akhir, pilih Lulus sebagai tujuan. Siswa yang keluar atau pindah sekolah
                dicatat per siswa dari menu <a href="{{ route('siswa.index') }}">Siswa</a> (tombol Lulus/Keluar).</p>
            <form method="get" action="{{ route('semester.kenaikan') }}" class="form-inline">
                <label class="mr-2">Kelas asal</label>
                <select class="form-control mr-2" name="kelas">
                    @foreach ($kelas as $item)
                    <option value="{{ $item->id_kelas }}" @selected($asal?->id_kelas === $item->id_kelas)>{{ $item->tingkat?->nama_tingkat }} - {{ $item->nama_kelas }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-outline-primary">Tampilkan</button>
            </form>
        </div>
    </div>
</div>
@if ($asal)
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Siswa {{ $asal->tingkat?->nama_tingkat }} - {{ $asal->nama_kelas }}</h4>
            <form action="{{ route('semester.simpan_kenaikan') }}" method="post">
                @csrf
                <input type="hidden" name="kelas" value="{{ $asal->id_kelas }}">
                <div class="form-inline mb-3">
                    <label class="mr-2">Naikkan semua ke</label>
                    <select class="form-control mr-2" id="tujuan_semua">
                        @foreach ($kelas as $item)
                        @if ($item->id_kelas !== $asal->id_kelas)
                        <option value="{{ $item->id_kelas }}">{{ $item->tingkat?->nama_tingkat }} - {{ $item->nama_kelas }}</option>
                        @endif
                        @endforeach
                        <option value="lulus">Lulus</option>
                    </select>
                    <button type="button" class="btn btn-outline-secondary" id="pakai_semua">Pakai untuk siswa yang naik</button>
                </div>
                <div class="form-inline mb-3">
                    <label class="mr-2">Tanggal lulus</label>
                    <input type="date" class="form-control" name="tanggal_lulus" value="{{ old('tanggal_lulus', now('Asia/Jakarta')->format('Y-m-d')) }}">
                    <small class="text-muted ml-2">Hanya dipakai untuk siswa yang dipilih Lulus.</small>
                </div>
                <table class="table table-bordered">
                    <tr>
                        <th width="20px">No</th>
                        <th>Nama</th>
                        <th>Kelas semester lalu</th>
                        <th width="260px">Tujuan</th>
                    </tr>
                    @forelse ($siswa as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->siswa->nama }}</td>
                        <td>{{ $item->kelas_lalu ? $item->kelas_lalu->namaTingkat().' - '.$item->kelas_lalu->namaKelas() : '-' }}</td>
                        <td>
                            @if ($item->nilai_terisi > 0)
                            <span class="text-muted">Sudah punya nilai di semester ini</span>
                            @else
                            <select class="form-control tujuan {{ $item->naik ? 'naik' : '' }}" name="tujuan[{{ $item->siswa->nisn }}]">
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
                        <td colspan="4" style="text-align:center">Tidak ada siswa di kelas ini.</td>
                    </tr>
                    @endforelse
                </table>
                @if ($siswa->isNotEmpty())
                <button type="submit" class="btn btn-gradient-primary float-right mt-3">Simpan kenaikan</button>
                @endif
            </form>
        </div>
    </div>
</div>
@endif
@endsection
@section('script')
<script>
    $('#pakai_semua').click(function () {
        $('select.tujuan.naik').val($('#tujuan_semua').val());
    });
</script>
@endsection
