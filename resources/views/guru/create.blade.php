@extends('layout.master')
@section('title', 'Siakad | Guru')
@section('content')
<x-page-header judul="Tambah Data Guru" icon="icon-[lucide--contact-round]" :breadcrumb="['Guru & pelajaran', 'Guru', 'Tambah Data Guru']" />

<form action="{{ route('guru.store') }}" method="post" enctype="multipart/form-data">
    @csrf
    <x-card>
        @include('guru._form', ['guru' => null])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('guru.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
@section('script')
<script type="module">
    siakad.pratinjauFoto('input[name="foto"]', '.preview-image');
</script>
@endsection
