@extends('layout.master')
@section('title', 'Siakad | Siswa')
@section('content')
<x-page-header judul="Ubah Data Siswa" icon="icon-[lucide--users-round]" :breadcrumb="['Siswa & kelas', 'Siswa', 'Ubah Data Siswa']">
    <a href="{{ route('log-akses.index', ['siswa' => $siswa->id_siswa]) }}" class="btn btn-ghost btn-sm">
        <span class="icon-[lucide--scroll-text] size-4"></span> Riwayat akses data
    </a>
    <a href="{{ route('siswa.salinan', $siswa->id_siswa) }}" class="btn btn-ghost btn-sm">
        <span class="icon-[lucide--download] size-4"></span> Unduh salinan data
    </a>
</x-page-header>

<form action="{{ route('siswa.update', $siswa->id_siswa) }}" method="post" enctype="multipart/form-data">
    @csrf
    <x-card>
        @include('siswa._form', ['siswa' => $siswa])
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('siswa.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </x-card>
</form>
@include('partials.reset-password', ['aksi' => route('siswa.reset_password', $siswa->id_siswa)])
@endsection
@section('script')
<script type="module">
    siakad.pratinjauFoto('input[name="foto"]', '.preview-image');
</script>
@endsection
