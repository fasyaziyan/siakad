@extends('layout.master')
@section('title', 'Siakad | Input Nilai')
@section('content')
@php
    // Baris yang bisa diisi (rapot belum dikunci). Ringkasan awal dihitung di
    // server; selagi guru mengetik, angkanya diperbarui resources/js/form-nilai.js.
    $bisaDiisi = $detnilai->reject(fn ($data) => in_array((string) $data->nisn, $terkunci, true))->values();
    $nilaiAwal = $bisaDiisi->map(fn ($data, $i) => old('nilai.'.$i, $data->nilai));
    $belumDinilai = $nilaiAwal->filter(fn ($n) => $n === null || $n === '')->count();
    $diBawahKkm = $kkm === null ? 0 : $nilaiAwal->filter(fn ($n) => is_numeric($n) && $n < $kkm)->count();
    $nomorInput = 0;
@endphp
<x-page-header :judul="'Input Nilai '.$mapel->nama_mapel" icon="mdi-pencil-box-outline" :breadcrumb="['Daftar Pelajaran', 'Input Nilai']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h6 class="card-title mb-0">Detail Kelas</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="tabel-detail-kelas">
                    <tr>
                        <th>Nama Kelas</th>
                        <th>:</th>
                        <th>{{ $mapel->kelas->nama_kelas }}</th>
                        <th>Jumlah Siswa</th>
                        <th>:</th>
                        <th>{{ $jml }} Siswa</th>
                    </tr>
                    <tr>
                        <th>Tingkat</th>
                        <th>:</th>
                        <th>{{ $mapel->kelas->tingkat->nama_tingkat }}</th>
                        <th>L/P</th>
                        <th>:</th>
                        <th>{{ $siswa->where('jenis_kelamin', 'Laki-laki')->count() }} /
                            {{ $siswa->where('jenis_kelamin', 'Perempuan')->count() }}</th>
                    </tr>
                    <tr>
                        <th>KKM</th>
                        <th>:</th>
                        <th>{{ $kkm ?? '-' }}</th>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <form action="{{ route('nilai.store') }}" method="post" data-form-nilai data-kkm="{{ $kkm }}">
            @csrf
            <input type="hidden" name="id_mapel[]" value="{{ $mapel->id_mapel }}">
            <h4 class="card-title">Mata Pelajaran {{ $mapel->nama_mapel }}</h4>

            @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <i class="mdi mdi-alert-circle"></i> Nilai belum disimpan. Perbaiki kotak yang ditandai merah, lalu simpan lagi.
            </div>
            @endif

            @if ($bisaDiisi->isNotEmpty())
            <p class="mb-3" data-ringkasan>
                <span class="badge badge-danger"><span data-jumlah="kosong">{{ $belumDinilai }}</span> belum dinilai</span>
                @if ($kkm !== null)
                <span class="badge badge-warning"><span data-jumlah="kurang">{{ $diBawahKkm }}</span> di bawah KKM ({{ $kkm }})</span>
                @else
                <span class="d-none" data-jumlah="kurang">0</span>
                @endif
                <small class="text-muted ml-2">dari {{ $bisaDiisi->count() }} siswa. Isi angka bulat 0 sampai 100, kosongkan kalau belum ada nilai.</small>
            </p>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered tabel-nilai">
                    <thead>
                        <tr>
                            <th class="kolom-no">No</th>
                            <th>Nama Siswa</th>
                            <th class="kolom-nilai">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detnilai as $data)
                        @if (in_array((string) $data->nisn, $terkunci, true))
                        {{-- Rapot dikunci: hanya ditampilkan, tidak ikut dikirim. --}}
                        <tr>
                            <td class="kolom-no">{{ $loop->iteration }}</td>
                            <td>{{ $data->nama }} <small class="text-muted">(rapot dikunci)</small></td>
                            <td class="kolom-nilai">{{ $data->nilai }}</td>
                        </tr>
                        @continue
                        @endif
                        @php($i = $nomorInput++)
                        <tr>
                            <td class="kolom-no">{{ $loop->iteration }}</td>
                            <td>
                                <input type="hidden" name="nisn[{{ $i }}]" value="{{ $data->nisn }}">
                                {{ $data->nama }}
                            </td>
                            <td class="kolom-nilai">
                                <x-input-nilai :name="'nilai['.$i.']'" :value="old('nilai.'.$i, $data->nilai)" :kkm="$kkm"
                                    :error="$errors->first('nilai.'.$i)" :label="'Nilai '.$data->nama" />
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bisaDiisi->isNotEmpty())
            <div class="mt-3 text-right">
                <button type="submit" class="btn btn-gradient-primary">Simpan Nilai</button>
            </div>
            @endif
        </form>
    </div>
</div>
@endsection
