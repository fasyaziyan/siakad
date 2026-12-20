{{-- Pesan berhasil dan pesan kesalahan form. --}}
@if (Session::has('success'))
<div class="alert alert-success" role="alert">
    <i class="mdi mdi-check-circle"></i> {{ Session::get('success') }}
</div>
@endif
@if ($errors->any())
<div class="alert alert-danger" role="alert">
    @foreach ($errors->all() as $pesan)
    <div><i class="mdi mdi-alert-circle"></i> {{ $pesan }}</div>
    @endforeach
</div>
@endif
