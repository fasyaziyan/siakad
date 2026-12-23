@extends('layout.master')
@section('title', 'Siakad | Mapel')
@section('content')
<x-page-header judul="Tambah Data Mapel" icon="icon-[lucide--book-open]" :breadcrumb="['Guru & pelajaran', 'Mata Pelajaran', 'Tambah Data Mapel']" />

<form action="{{ route('mapel.store') }}" method="post">
    @csrf
    <x-card>
        @include('mapel._form', ['mapel' => null])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('mapel.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@endsection
@section('script')
<script type="module">
    $('.js-example-basic-single').select2({ width: '100%' });
</script>
@endsection
