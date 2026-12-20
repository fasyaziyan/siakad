@extends('layout.master')
@section('title', 'Siakad | Tingkat')
@section('content')
<x-page-header judul="Tambah Data Tingkat" icon="mdi-file-document-box" :breadcrumb="['Tingkat', 'Tambah Data Tingkat']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('tingkat.store') }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Tingkat</label>
                            <input class="form-control" autocomplete="off" name="nama_tingkat"
                                value="{{ old('nama_tingkat') }}">
                            @error('nama_tingkat')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <br>
                            <button type="submit" class="btn btn-gradient-primary float-right">Submit</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
