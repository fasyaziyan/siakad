@extends('layout.master')
@section('title', 'Siakad | Change Password')
@section('content')
<x-page-header judul="Ganti Password" icon="icon-[lucide--key-round]" :breadcrumb="['Profil', 'Ganti Password']" />
<x-card class="max-w-xl">
    <livewire:guru-change-password />
</x-card>
@endsection
@section('script')
    <script type="module">
        window.addEventListener('swal:modal', event => {
            Swal.fire({
                title: event.detail.title,
                text: event.detail.text,
                icon: event.detail.icon,
                showConfirmButton: false
            })
            setTimeout(function () {
                window.location.reload();
            }, event.detail.timer);
        });
    </script>
@endsection
