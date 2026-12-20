@extends('layout.master')
@section('title', 'Siakad | Semester')
@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi mdi-calendar-check menu-icon"></i>
        </span> Semester
    </h3>
</div>
@include('layout._pesan')
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Semester berjalan</h4>
            @if ($semester->count() > 1)
            <div class="alert alert-warning" role="alert">
                <i class="mdi mdi-alert"></i> Kelas memakai lebih dari satu semester. Tutup semester yang lama ke semester yang sama supaya seluruh sekolah memakai satu semester.
            </div>
            @endif
            <table class="table table-bordered">
                <tr>
                    <th>Semester</th>
                    <th style="text-align:center">Kelas</th>
                    <th style="text-align:center">Siswa</th>
                    <th style="text-align:center">Rapot dikunci</th>
                </tr>
                @forelse ($semester as $item)
                <tr>
                    <td>{{ $item->kurikulum->tahun_ajaran }} {{ $item->kurikulum->semester }}</td>
                    <td style="text-align:center">{{ $item->kelas }}</td>
                    <td style="text-align:center">{{ $item->siswa }}</td>
                    <td style="text-align:center">{{ $item->terkunci }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="text-align:center">Belum ada kelas yang memakai semester.</td>
                </tr>
                @endforelse
            </table>
        </div>
    </div>
</div>
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Tutup semester</h4>
            <p>Semua rapot semester ini dikunci: nilai dan catatan wali tidak bisa diubah lagi, dan kelas, wali, nama mapel serta KKM-nya dibekukan. Setelah itu semua kelas pindah ke semester tujuan dan siswa tetap di kelasnya. Di akhir tahun ajaran, naikkan siswa lewat <a href="{{ route('semester.kenaikan') }}">Kenaikan kelas</a> setelah langkah ini.</p>
            @if ($tujuan->isEmpty())
            <p class="text-danger">Belum ada semester tujuan yang kosong. Buat dulu kurikulum untuk semester berikutnya di menu <a href="{{ route('kurikulum.index') }}">Kurikulum</a>.</p>
            @else
            <form action="{{ route('semester.tutup') }}" method="post">
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Semester yang ditutup</label>
                            <select class="form-control" name="asal">
                                @foreach ($semester as $item)
                                <option value="{{ $item->kurikulum->id_kuri }}">{{ $item->kurikulum->tahun_ajaran }} {{ $item->kurikulum->semester }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Pindah ke semester</label>
                            <select class="form-control" name="tujuan">
                                @foreach ($tujuan as $item)
                                <option value="{{ $item->id_kuri }}">{{ $item->tahun_ajaran }} {{ $item->semester }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-check">
                    <label class="form-check-label">
                        <input type="checkbox" class="form-check-input" name="konfirmasi" value="1"> Saya sudah memastikan semua nilai dan catatan semester ini lengkap.
                    </label>
                </div>
                <button type="submit" class="btn btn-gradient-danger float-right">Tutup semester</button>
            </form>
            @endif
        </div>
    </div>
</div>
@endsection
