@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Tambah Data Siswa" icon="mdi-file-document-box" :breadcrumb="['Siswa', 'Tambah Data Siswa']" />

<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('siswa.store') }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>NISN</label>
                    <input autocomplete="off" class="form-control" name="nisn" value="{{ old('nisn') }}">
                    @error('nisn')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Nama Siswa</label>
                    <input autocomplete="off" class="form-control" name="nama" value="{{ old('nama') }}">
                    @error('nama')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Jenis Kelamin</label>
                    <select class="form-control" name="jenis_kelamin">
                        <option selected disabled value>Pilih Jenis Kelamin</option>
                        <option value="Laki Laki" {{ old('jenis_kelamin') == "Laki Laki" ? 'selected' : ''}}>Laki - Laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin') == "Perempuan" ? 'selected' : ''}}>Perempuan</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tempat Lahir</label>
                            <input autocomplete="off" class="form-control" name="tempat_lahir" value="{{ old('tempat_lahir') }}">
                            @error('tempat_lahir')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tanggal Lahir</label>
                            <input autocomplete="off" type="date" class="form-control" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}">
                            @error('tanggal_lahir')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea autocomplete="off" class="form-control" name="alamat" value="{{ old('alamat') }}">{{ old('alamat') }}</textarea>
                    @error('alamat')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Telepon</label>
                    <input autocomplete="off" class="form-control" name="telepon" value="{{ old('telepon') }}">
                    @error('telepon')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Agama</label>
                    <input autocomplete="off" class="form-control" name="agama" value="{{ old('agama') }}">
                    @error('agama')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Ayah</label>
                            <input autocomplete="off" class="form-control" name="nama_ayah" value="{{ old('nama_ayah') }}">
                            @error('nama_ayah')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Ibu</label>
                            <input autocomplete="off" class="form-control" name="nama_ibu" value="{{ old('nama_ibu') }}">
                            @error('nama_ibu')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Kelas</label>
                            <select class="form-control" name="id_kelas">
                                <option selected disabled>Pilih Kelas</option>
                                @foreach ($kelas as $data)
                                <option value="{{ $data->id_kelas }}" {{ old('id_kelas') == $data->id_kelas ? 'selected' : ''}}>{{ $data->tingkat->nama_tingkat }} -
                                    {{ $data->nama_kelas }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Email</label>
                            <input autocomplete="off" type="email" class="form-control" name="email" value="{{ old('email') }}">
                            @error('email')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                </div>
                    <div class="form-group">
                        <label>Foto</label>
                        <img class="preview-image mb-3 col-sm-3">
                        <input class="form-control" autocomplete="off" name="foto" type="file" value="{{ old('foto') }}">
                        @error('foto')
                        <h6 class="text-danger">{{ $message }}</h6>
                        @enderror
                    </div>
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Submit</button>
            </form>
        </div>
    </div>
</div>
@endsection
@section('script')
<script type="module">
    // Pratinjau foto sebelum disimpan.
    document.querySelector('input[name="foto"]')?.addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = () => $('.preview-image').attr('src', reader.result);
        reader.readAsDataURL(file);
    });
</script>
@endsection
