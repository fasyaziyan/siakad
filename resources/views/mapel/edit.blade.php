@extends('layout.master')
@section('title', 'Siakad | Mapel')
@section('content')
<x-page-header judul="Ubah Data Mapel" icon="icon-[lucide--book-open]" :breadcrumb="['Guru & pelajaran', 'Mata Pelajaran', 'Ubah Data Mapel']" />

<form action="{{ route('mapel.update', $mapel->id_mapel) }}" method="post">
    @csrf
    <x-card>
        @include('mapel._form', ['mapel' => $mapel])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('mapel.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.status-master', ['aksi' => route('mapel.aktif', $mapel->id_mapel), 'aktif' => $mapel->aktif, 'jenis' => 'mapel',
    'akibat' => 'Mapel nonaktif tidak muncul di daftar pelajaran guru dan tidak ditambahkan ke rapot baru. Nilai yang sudah ada tetap di rapot.'])
@endsection
@section('script')
<script type="module">
    $('.js-example-basic-single').select2({ width: '100%' });
</script>
@endsection
