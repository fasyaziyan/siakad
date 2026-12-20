@extends('layout.master')
@section('title', 'Siakad | Admin')

@section('content')
<x-page-header judul="Tambah Data Admin" icon="mdi-account-card-details" :breadcrumb="['Admin', 'Tambah Data Admin']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.store') }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input class="form-control" autocomplete="off" name="name" value="{{ old('name') }}">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control" autocomplete="off" name="email" value="{{ old('email') }}">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input class="form-control" autocomplete="off" name="password" value="{{ old('password') }}">
                </div>
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Submit</button>
        </div>
    </div>
    </form>
</div>
@endsection()
@section('script')
<script type="module">
    var picker = new Pikaday({
        field: document.getElementById('datepicker'),
        format: 'D/MM/YYYY',
        toString(date, format) {
            // you should do formatting based on the passed format,
            // but we will just return 'D/M/YYYY' for simplicity
            const day = date.getDate();
            const month = date.getMonth() + 1;
            const year = date.getFullYear();
            return `${day}/${month}/${year}`;
        }
    });

</script>
@endsection
