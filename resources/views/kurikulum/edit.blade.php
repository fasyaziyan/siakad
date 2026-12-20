@extends('layout.master')
@section('title', 'Siakad | Kurikulum')

@section('content')
<x-page-header judul="Edit Data Kurikulum" icon="mdi-account-card-details" :breadcrumb="['Kurikulum', 'Edit Data Kurikulum']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            @if ($terkunci)
            <div class="alert alert-warning">
                Kurikulum ini sudah dipakai untuk nilai atau rapot, jadi tahun ajaran dan semesternya tidak bisa
                diedit lagi supaya rapot lama tidak ikut berubah. Untuk semester baru, buat kurikulum baru lewat
                <a href="{{ route('kurikulum.create') }}">Tambah Data</a>.
            </div>
            @endif
            <form action="{{ route('kurikulum.update', $kurikulum->id_kuri) }}" method="post"
                enctype='multipart/form-data'>
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tahun Ajaran</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <input class="form-control" autocomplete="off" name="tahun_ajaran1" {{ $terkunci ? 'disabled' : '' }}
                                        value="{{ $tahun_ajaran1 }}">
                                    @error('tahun_ajaran1')
                                    <h6 class="text-danger">{{ $message }}</h6>
                                    @enderror
                                </div>
                                <div class="col-md-1">
                                    <h5 style="margin-top:10px">/</h5>
                                </div>
                                <div class="col-md-4">
                                    <input class="form-control" autocomplete="off" name="tahun_ajaran2" {{ $terkunci ? 'disabled' : '' }}
                                        value="{{ $tahun_ajaran2 }}">
                                    @error('tahun_ajaran2')
                                    <h6 class="text-danger">{{ $message }}</h6>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Semester</label>
                            <select class="form-control" name="semester" {{ $terkunci ? 'disabled' : '' }}>
                                <option disabled selected>Pilih Semester</option>
                                <option value="Ganjil" {{ $kurikulum->semester == "Ganjil" ? 'selected' : ''}}>Semester Ganjil (I)
                                </option>
                                <option value="Genap" {{ $kurikulum->semester == "Genap" ? 'selected' : ''}}>Semester Genap (II)
                                </option>
                            </select>
                            @error('semester')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                </div>
                @unless ($terkunci)
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Simpan</button>
                @endunless
        </div>
    </div>
    </form>
</div>
@endsection
