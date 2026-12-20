@extends('layout.master')
@section('title', 'Siakad | Kelas')

@section('content')
<x-page-header judul="Data Kelas" icon="mdi-account-card-details" :breadcrumb="['Kelas', 'Ubah Data Kelas']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('kelas.update', $kelas->id_kelas) }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>ID Kelas</label>
                    <input class="form-control" disabled autocomplete="off" name="id_kelas"
                        value="{{ $kelas->id_kelas }}">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Kelas</label>
                            <input class="form-control" autocomplete="off" name="nama_kelas"
                                value="{{ $kelas->nama_kelas}}">
                            @error('nama_kelas')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tingkatan</label>
                            <select class="form-control" name="id_tingkat">
                                <option disabled selected>Pilih Tingkatan</option>
                                @foreach ($tingkat as $tingkat)
                                <option value="{{ $tingkat->id_tingkat }}"
                                    {{ $kelas->id_tingkat == $tingkat->id_tingkat ? 'selected' : ''}}>
                                    {{ $tingkat->nama_tingkat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Wali Kelas</label>
                            <select class="form-control js-example-basic-single" name="nip">
                                <option disabled selected>Pilih wali</option>
                                @foreach ($guru as $data)
                                <option value="{{ $data->nip }}" {{ $data->nip == $kelas->nip ? 'selected' : '' }}>
                                    {{ $data->nama_guru }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tahun Ajaran</label>
                            @if ($semester_terkunci)
                            {{-- Kelas sudah punya nilai: semester diganti lewat menu Semester. --}}
                            <input type="hidden" name="id_kuri" value="{{ $kelas->id_kuri }}">
                            <select class="form-control" disabled>
                                @foreach ($kurikulum as $data)
                                @if ($data->id_kuri == $kelas->id_kuri)
                                <option selected>Semester {{ $data->semester }} {{ $data->tahun_ajaran }}</option>
                                @endif
                                @endforeach
                            </select>
                            <small class="text-muted">Kelas ini sudah punya nilai. Ganti semester lewat menu <a href="{{ route('semester.index') }}">Semester</a>.</small>
                            @else
                            <select class="form-control js-example-basic-single" name="id_kuri">
                                <option disabled selected>Pilih Tahun Ajaran</option>
                                @foreach ($kurikulum as $data)
                                <option value="{{ $data->id_kuri }}" {{ $data->id_kuri == $kelas->id_kuri ? 'selected' : '' }}>Semester {{ $data->semester }} {{ $data->tahun_ajaran }}</option>
                                @endforeach
                            </select>
                            @endif
                            @error('id_kuri')
                            <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Simpan</button>
        </div>
    </div>
    </form>
</div>
@endsection
@section('script')
<script type="module">
    $(document).ready(function() {
        $('.js-example-basic-single').select2();
    });
</script>
@endsection