@props(['judul', 'icon' => 'mdi-account-card-details', 'breadcrumb' => []])
{{--
    Judul halaman dengan ikon, dan breadcrumb atau isi lain di kanan.
    <x-page-header judul="Guru" icon="mdi-account-card-details" :breadcrumb="['Guru', 'Home']" />
    Isi slot (misalnya tanggal di dashboard) menggantikan breadcrumb.
--}}
<div class="page-header">
    <h3 class="page-title">
        <span class="page-title-icon bg-gradient-primary text-white mr-2">
            <i class="mdi {{ $icon }}"></i>
        </span> {{ $judul }}
    </h3>
    @if ($slot->isNotEmpty())
    <nav aria-label="breadcrumb">
        {{ $slot }}
    </nav>
    @elseif ($breadcrumb)
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            @foreach ($breadcrumb as $item)
            @if ($loop->last)
            <li class="breadcrumb-item active" aria-current="page">{{ $item }}</li>
            @else
            <li class="breadcrumb-item"><a href="#">{{ $item }}</a></li>
            @endif
            @endforeach
        </ol>
    </nav>
    @endif
</div>
