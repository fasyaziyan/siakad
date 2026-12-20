@extends('layout.master')
@section('title', 'Siakad | Tingkat')
@section('content')
<x-page-header judul="Edit Data Tingkat" icon="mdi-file-document-box" :breadcrumb="['Tingkat', 'Edit Data Tingkat']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('tingkat.update',$tingkat->id_tingkat) }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>ID Mapel</label>
                    <input type="text" class="form-control" disabled name="id_tingkat" value="{{ $tingkat->id_tingkat}}">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Tingkat</label>
                            <input class="form-control" name="nama_tingkat" value="{{ $tingkat->nama_tingkat}}" autocomplete="off">
                            @error('nama_tingkat')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <br>
                            <button type="submit" class="btn btn-gradient-primary float-right">Simpan</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
