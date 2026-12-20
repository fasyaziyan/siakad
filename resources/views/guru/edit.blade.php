@extends('layout.master')
@section('title', 'Siakad | Guru')
@section('content')
<x-page-header judul="Edit Data Guru" icon="mdi-account-card-details" :breadcrumb="['Guru', 'Edit Data Guru']" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <form action="{{ route('guru.update', $guru->nip) }}" method="post" enctype='multipart/form-data'>
                @csrf
                <div class="form-group">
                    <label>NIP</label>
                    <input type="text" class="form-control" disabled autocomplete="off" name="nip" value="{{ $guru->nip }}">
                    @error('nip')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input class="form-control @error('nama_guru') is-invalid @enderror" autocomplete="off" name="nama_guru" value="{{ $guru->nama_guru}}">
                    @error('nama_guru')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Jenis Kelamin</label>
                    <select class="form-control @error('jenis_kelamin') is-invalid @enderror" name="jenis_kelamin">
                        <option disabled value>Pilih Jenis Kelamin</option>
                        <option value="Laki Laki" {{ $guru->jenis_kelamin == "Laki Laki" ? 'selected' : ''}}>Laki Laki
                        </option>
                        <option value="Perempuan" {{ $guru->jenis_kelamin == "Perempuan" ? 'selected' : ''}}>Perempuan
                        </option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tempat Lahir</label>
                            <input class="form-control @error('tempat_lahir') is-invalid @enderror" autocomplete="off" name="tempat_lahir"
                                value="{{ $guru->tempat_lahir }}">
                            @error('tempat_lahir')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Tanggal Lahir</label>
                            <input type="date" class="form-control @error('tanggal_lahir') is-invalid @enderror" autocomplete="off" name="tanggal_lahir"
                                value="{{ $guru->tanggal_lahir}}">
                            @error('tanggal_lahir')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea class="form-control @error('alamat') is-invalid @enderror" autocomplete="off" name="alamat"
                        value="{{ $guru->alamat }}">{{ $guru->alamat }}</textarea>
                    @error('alamat')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Telepon</label>
                    <input class="form-control @error('telepon') is-invalid @enderror" autocomplete="off" name="telepon" value="{{ $guru->telepon }}">
                    @error('telepon')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Agama</label>
                            <input class="form-control @error('agama') is-invalid @enderror" autocomplete="off" name="agama" value="{{ $guru->agama}}">
                            @error('agama')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Pendidikan</label>
                            <input class="form-control @error('pendidikan') is-invalid @enderror" autocomplete="off" name="pendidikan"
                                value="{{ $guru->pendidikan }}">
                            @error('pendidikan')
                            <h6 class="text-danger">{{ $message }}</h6>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control @error('email') is-invalid @enderror" autocomplete="off" name="email" value="{{ $guru->email }}">
                    @error('email')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <div class="form-group">
                    <label>Foto</label>
                    <input type="hidden" name="oldfoto" value="{{ $guru->foto }}">
                    @if ($guru->foto)
                    <img src="{{ asset('img/guru/' . $guru->foto) }}" alt="{{ $guru->nama_guru }}"
                        class="preview-image mb-3 col-sm-3">
                    @else
                    <img class="preview-image mb-3 col-sm-3">
                    @endif
                    <input class="form-control" autocomplete="off" name="foto" type="file" value="{{ old('foto') }}">
                    @error('foto')
                    <h6 class="text-danger">{{ $message }}</h6>
                    @enderror
                </div>
                <button type="submit" class="btn btn-gradient-primary mr-2 float-right">Simpan</button>
        </div>
    </div>
    </form>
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