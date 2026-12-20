{{-- Ekstrakurikuler siswa di semester rapot ini, kalau komponennya dipakai sekolah. --}}
@if ($rapor->pakai('ekskul'))
<div class="mt-6">
    <h3 class="mb-2 font-semibold">Ekstrakurikuler</h3>
    <div class="overflow-x-auto rounded-box border border-base-300">
        <table class="table table-sm">
            <thead class="bg-base-200">
                <tr>
                    <th class="w-12">No</th>
                    <th>Kegiatan</th>
                    <th class="w-32">Predikat</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ekskul as $e)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="font-medium">{{ $e->nama }}</td>
                    <td>{{ $e->predikat ?? '-' }}</td>
                    <td class="text-sm">{{ $e->keterangan ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-4 text-center text-base-content/50">Tidak ikut ekstrakurikuler di semester ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
