{{-- Kokurikuler siswa di semester rapot ini. --}}
@if ($rapor->pakai('kokurikuler') && $kokurikuler->isNotEmpty())
<div class="mt-6">
    <h3 class="mb-2 font-semibold">Kokurikuler</h3>
    <div class="space-y-2">
        @foreach ($kokurikuler as $k)
        <div class="rounded-box border border-base-300 p-4">
            <div class="font-medium">{{ $k->nama }}</div>
            <p class="text-sm text-base-content/80">{{ $k->deskripsi ?? 'Belum ada capaian.' }}</p>
        </div>
        @endforeach
    </div>
</div>
@endif
