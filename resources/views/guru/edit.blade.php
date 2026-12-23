@extends('layout.master')
@section('title', 'Siakad | Guru')
@section('content')
<x-page-header judul="Ubah Data Guru" icon="icon-[lucide--contact-round]" :breadcrumb="['Guru & pelajaran', 'Guru', 'Ubah Data Guru']" />

<form action="{{ route('guru.update', $guru->id_guru) }}" method="post" enctype="multipart/form-data">
    @csrf
    <x-card>
        @include('guru._form', ['guru' => $guru])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('guru.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.reset-password', ['aksi' => route('guru.reset_password', $guru->id_guru)])
@include('partials.status-master', ['aksi' => route('guru.aktif', $guru->id_guru), 'aktif' => $guru->aktif, 'jenis' => 'guru',
    'akibat' => 'Guru nonaktif tidak bisa login dan tidak muncul di pilihan wali kelas dan guru pengajar. Ganti dulu wali kelas dan mapel yang dipegangnya.'])
@endsection
@section('script')
<script type="module">
    siakad.pratinjauFoto('input[name="foto"]', '.preview-image');
</script>
@endsection
