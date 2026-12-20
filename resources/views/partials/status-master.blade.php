{{--
    Kotak status aktif/nonaktif data master di halaman ubah (guru, kelas, mapel).
    @include('partials.status-master', ['aksi' => route('guru.aktif', $guru), 'aktif' => $guru->aktif, 'jenis' => 'guru', 'akibat' => '...'])
--}}
<x-card judul="Status" class="mt-6 max-w-4xl">
    @if (session('status_master'))
    <div role="alert" class="alert alert-success alert-soft mb-4">
        <span class="icon-[lucide--circle-check] size-5"></span>
        <span>{{ session('status_master') }}</span>
    </div>
    @endif
    @error('status_master')
    <div role="alert" class="alert alert-error alert-soft mb-4">
        <span class="icon-[lucide--circle-alert] size-5"></span>
        <span>{{ $message }}</span>
    </div>
    @enderror

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="text-sm">
            @if ($aktif)
            <span class="badge badge-success badge-soft">Aktif</span>
            <p class="mt-2 text-base-content/70">{{ $akibat }}</p>
            @else
            <span class="badge badge-neutral badge-soft">Nonaktif</span>
            <p class="mt-2 text-base-content/70">{{ ucfirst($jenis) }} ini tidak muncul di pilihan dan daftar kerja. Nilai dan rapot lama tetap utuh.</p>
            @endif
        </div>
        <form action="{{ $aksi }}" method="post">
            @csrf
            <input type="hidden" name="aktif" value="{{ $aktif ? 0 : 1 }}">
            @if ($aktif)
            <button type="submit" class="btn btn-soft btn-sm">Nonaktifkan {{ $jenis }}</button>
            @else
            <button type="submit" class="btn btn-success btn-sm">Aktifkan lagi</button>
            @endif
        </form>
    </div>
</x-card>
