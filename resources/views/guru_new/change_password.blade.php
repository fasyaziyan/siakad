@extends('layout.master')
@section('title', 'Siakad | Change Password')
@section('content')
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi mdi-account-card-details menu-icon"></i>
        </span> Ganti Password
    </h3>
</div>
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body">
            <livewire:guru-change-password />
        </div>
    </div>
</div>
@endsection
@section('script')
    <script>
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
