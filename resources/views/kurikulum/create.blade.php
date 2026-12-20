@extends('layout.master')
@section('title', 'Siakad | Kurikulum')

@section('content')
<x-page-header judul="Tambah Data Kurikulum" icon="mdi-account-card-details" :breadcrumb="['Kurikulum', 'Tambah Data Kurikulum']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('kurikulum.store') }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="row">
                  <div class="col-md-6">
                      <div class="form-group">
                          <label>Tahun Ajaran</label>
                          <div class="row">
                            <div class="col-md-4">
                                <input class="form-control" autocomplete="off" name="tahun_ajaran1" value="{{ old('tahun_ajaran1') }}">
                                @error('tahun_ajaran1')
                                    <h6 class="text-danger">{{ $message }}</h6>
                                @enderror
                            </div>
                            <div class="col-md-1">
                                <h5 style="margin-top:10px">/</h5>
                            </div>
                            <div class="col-md-4">
                                <input class="form-control" autocomplete="off" name="tahun_ajaran2" value="{{ old('tahun_ajaran2') }}">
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
                          <select class="form-control" name="semester">
                            <option disabled selected>Pilih Semester</option>
                            <option value="Ganjil" {{ old('semester') == "Ganjil" ? 'selected' : ''}}>Semester Ganjil (I)</option>
                            <option value="Genap" {{ old('semseter') == "Genap" ? 'selected' : ''}}>Semester Genap (II)</option>
                          </select>
                      </div>
                  </div>
              </div>
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Submit</button>
        </div>
    </div>
    </form>
</div>
@endsection
