@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<style>
    .table, .table th, .table td {
        border: 1px solid rgb(136, 133, 133);
        border-collapse: collapse;
        color: rgb(0, 0, 0);
    }
    </style>
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi mdi-account-card-details menu-icon"></i>
        </span> Detail Raport Siswa
    </h3>
</div>
@include('layout._pesan')
@include('rapot._pilih_semester', ['rute' => 'nilai.showadmin'])
@if ($riwayat?->exists)
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body py-3">
            @if ($rapot_terkunci)
            <p class="mb-2"><i class="mdi mdi-lock"></i> Rapot ini dikunci {{ $riwayat->dikunci_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}@if ($riwayat->dikunci_oleh) oleh {{ $riwayat->dikunci_oleh }}@endif. Nilai dan catatan tidak bisa diubah.</p>
            <form action="{{ route('nilai.buka', ['siswa' => $siswa->nisn, 'kuri' => $id_kuri]) }}" method="post" class="form-inline">
                @csrf
                <input type="text" class="form-control mr-2 flex-grow-1" name="alasan" maxlength="255" placeholder="Alasan buka kunci, misalnya salah input nilai Matematika" autocomplete="off">
                <button type="submit" class="btn btn-outline-danger">Buka kunci</button>
            </form>
            @elseif ($rapot_dibuka)
            <p class="mb-2"><i class="mdi mdi-lock-open"></i> Kunci rapot ini sedang dibuka untuk koreksi. Kunci lagi setelah selesai.</p>
            <form action="{{ route('nilai.kunci', ['siswa' => $siswa->nisn, 'kuri' => $id_kuri]) }}" method="post">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Kunci lagi</button>
            </form>
            @else
            <p class="mb-0"><i class="mdi mdi-lock-open-outline"></i> Rapot belum dikunci. Rapot dikunci saat semester ditutup di menu Semester.</p>
            @endif
            @if ($log_kunci->isNotEmpty())
            <ul class="mt-3 mb-0 small text-muted">
                @foreach ($log_kunci as $log)
                <li>{{ $log->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}: {{ $log->aksi === 'buka' ? 'dibuka' : 'dikunci' }}@if ($log->oleh) oleh {{ $log->oleh }}@endif @if ($log->alasan)({{ $log->alasan }})@endif</li>
                @endforeach
            </ul>
            @endif
        </div>
    </div>
</div>
@endif
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <table>
                <tr>
                    <th width="200px" height="30px">NISN</th>
                    <th width="10px">:</th>
                    <th width="400px">{{ $siswa->nisn }}</th>
                    <input type="hidden" name="nisn" value="{{ $siswa->nisn }}">
                    <th width="200px">Kelas</th>
                    <th width="10px">:</th>
                    <th>{{ $label['tingkat'] }} - {{ $label['kelas'] }}</th>
                    <input type="hidden" name="id_kelas" value="{{ $siswa->id_kelas }}">
                </tr>
                <tr>
                    <th>Nama Siswa</th>
                    <th>:</th>
                    <th>{{ $siswa->nama }}</th>
                    <th>Semester</th>
                    <th>:</th>
                    <th>{{ $label['semester'] }}</th>
                    <input type="hidden" name="id_kuri" value="{{ $id_kuri }}">
                </tr>
            </table>
        </div>
    </div>
</div>
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            @if ($boleh_koreksi)
            <form action="{{ route('nilai.koreksi', ['siswa' => $siswa->nisn, 'kuri' => $id_kuri]) }}" method="post">
            @csrf
            @endif
            <table class="table table-bordered">
                <tr style="background-color: #C1C1B7">
                    <th width="20px">No</th>
                    <th width="50px" style="text-align:center">Kode Mapel</th>
                    <th>Nama Mapel</th>
                    <th width="40px" style="text-align:center">KKM</th>
                    <th width="40px" style="text-align:center">Nilai</th>
                </tr>
                @forelse ($nilai as $data)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $data->id_mapel }}</td>
                    <td>{{ $data->nama_mapel}}</td>
                    <td style="text-align:center">{{ $kkm }}</td>
                    @if ($boleh_koreksi)
                    <td><input type="text" class="form-control" name="nilai[{{ $data->id_detnilai }}]" value="{{ $data->nilai }}" autocomplete="off" style="text-align: center"></td>
                    @elseif ($data->nilai == null)
                    <td style="text-align: center; border: 2px solid red; background-color: #FFCECE"></td>
                    @else
                    <td style="text-align:center">{{ $data->nilai }}</td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align:center">Belum ada nilai untuk semester ini.</td>
                </tr>
                @endforelse
                <tr>
                    <th colspan="4" style="text-align: center; background-color: #C1C1B7">Jumlah</th>
                    <th style="text-align: center">{{ $total }}</th>
                </tr>
                <tr>
                    <th colspan="4" style="text-align: center; background-color: #C1C1B7">Rata Rata</th>
                    <th style="text-align: center">{{ $rata_rata}}</th>
                </tr>
            </table>
            <div class="form-group">
                <label>Catatan Wali Kelas</label>
                <textarea class="form-control" autocomplete="off" name="keterangan" @disabled(! $boleh_koreksi)>{{ $catatan?->keterangan }}</textarea>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Sakit</label>
                        <input class="form-control" type="text" autocomplete="off" name="sakit"
                            value="{{ $catatan?->sakit }}" style="text-align: center" @disabled(! $boleh_koreksi)>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Izin</label>
                        <input class="form-control" type="text" autocomplete="off" name="izin"
                            value="{{ $catatan?->izin }}" style="text-align: center" @disabled(! $boleh_koreksi)>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Alfa</label>
                        <input class="form-control" type="text" autocomplete="off" name="alpa"
                            value="{{ $catatan?->alpa }}" style="text-align: center" @disabled(! $boleh_koreksi)>
                    </div>
                </div>
            </div>
            @if ($boleh_koreksi)
            <button type="submit" class="btn btn-gradient-primary float-right">Simpan koreksi</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
