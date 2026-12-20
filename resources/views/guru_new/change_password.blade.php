@extends('layout.master')
@section('title', 'Siakad | Change Password')
@section('content')
<x-page-header judul="Ganti Password" icon="mdi-account-card-details" />
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <livewire:guru-change-password />
        </div>
    </div>
</div>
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
