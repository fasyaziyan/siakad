{{--
    Tabel nilai rapot: mapel, kriteria, nilai akhir, predikat, capaian kompetensi
    (deskripsi), jumlah dan rata-rata.
    $koreksi true: nilai bisa diubah admin (input nilai[id_detnilai]).
--}}
<div class="overflow-x-auto rounded-box border border-base-300">
    <table class="table">
        <thead class="bg-base-200">
            <tr>
                <th class="w-12">No</th>
                <th class="w-24">Kode</th>
                <th>Nama Mapel</th>
                <th class="w-20 text-center">Kriteria</th>
                <th class="w-28 text-center">Nilai Akhir</th>
                <th class="w-20 text-center">Predikat</th>
                <th class="min-w-64">Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($nilai as $data)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="font-mono text-sm text-base-content/60">{{ $data->kode_mapel ?? "-" }}</td>
                <td class="font-medium">{{ $data->nama_mapel }}</td>
                <td class="text-center">{{ $data->kriteria }}</td>
                @if ($koreksi ?? false)
                <td><input type="text" class="input input-sm w-full text-center" name="nilai[{{ $data->id_detnilai }}]" value="{{ $data->nilai }}" autocomplete="off" aria-label="Nilai {{ $data->nama_mapel }}"></td>
                @elseif ($data->nilai == null)
                <td class="text-center"><span class="badge badge-error badge-soft badge-sm">Kosong</span></td>
                @else
                <td @class(['text-center font-semibold tabular-nums', 'text-warning-content bg-warning/15' => $data->nilai < $data->kriteria])>{{ $data->nilai }}</td>
                @endif
                <td class="text-center">{{ $data->predikat ?? '-' }}</td>
                <td class="text-sm text-base-content/80">{{ $data->deskripsi_capaian ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="py-8 text-center text-base-content/50">Belum ada nilai untuk semester ini.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot class="bg-base-200 text-base-content">
            <tr>
                <th colspan="4" class="text-right">Jumlah</th>
                <th class="text-center">{{ $total }}</th>
                <th colspan="2"></th>
            </tr>
            <tr>
                <th colspan="4" class="text-right">Rata-rata</th>
                <th class="text-center">{{ $rata_rata }}</th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
    </table>
</div>
