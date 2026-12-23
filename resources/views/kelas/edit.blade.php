@extends('layout.master')
@section('title', 'Siakad | Kelas')
@section('content')
<x-page-header judul="Ubah Data Kelas" icon="icon-[lucide--school]" :breadcrumb="['Siswa & kelas', 'Kelas', 'Ubah Data Kelas']" />

<form action="{{ route('kelas.update', $kelas->id_kelas) }}" method="post">
    @csrf
    <x-card>
        @include('kelas._form', ['kelas' => $kelas])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('kelas.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.status-master', ['aksi' => route('kelas.aktif', $kelas->id_kelas), 'aktif' => $kelas->aktif, 'jenis' => 'kelas',
    'akibat' => 'Kelas nonaktif tidak muncul di pilihan kelas siswa dan kenaikan kelas. Pindahkan dulu siswa aktif di kelas ini.'])
@endsection
@section('script')
<script type="module">
    $('.js-example-basic-single').select2({ width: '100%' });
</script>
@endsection
