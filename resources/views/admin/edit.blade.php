@extends('layout.master')
@section('title', 'Siakad | Admin')

@section('content')
<x-page-header judul="Data Admin" icon="mdi-account-card-details" :breadcrumb="['Admin', 'Ubah Data Admin']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.update', $admin->id) }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input class="form-control" autocomplete="off" name="name" value="{{ $admin->name }}">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control" autocomplete="off" name="email" value="{{ $admin->email }}">
                </div>
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Simpan</button>
        </div>
    </div>
    </form>
</div>
@endsection
