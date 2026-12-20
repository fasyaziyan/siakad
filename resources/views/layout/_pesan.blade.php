{{-- Pesan berhasil dan pesan kesalahan form. --}}
@if (Session::has('success'))
<div role="alert" class="alert alert-success alert-soft mb-6">
    <span class="icon-[lucide--circle-check] size-5"></span>
    <span>{{ Session::get('success') }}</span>
</div>
@endif
@if ($errors->any())
<div role="alert" class="alert alert-error alert-soft mb-6 items-start">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <div class="space-y-1">
        @foreach ($errors->all() as $pesan)
        <div>{{ $pesan }}</div>
        @endforeach
    </div>
</div>
@endif
