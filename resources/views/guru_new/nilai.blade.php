@extends('layout.master')
@section('title', 'Siakad | Input Nilai')
@section('content')
@php
    // Dengan tujuan pembelajaran (TP), nilai akhir dihitung dari nilai tiap TP
    // dan sumatif akhir semester (SAS); tanpa TP, guru mengisi nilai akhir.
    $pakaiTujuan = $tujuan->isNotEmpty();
    // Baris yang bisa diisi (rapot belum dikunci). Ringkasan awal dihitung di
    // server dari nilai akhir; selagi guru mengetik, angkanya diperbarui
    // resources/js/form-nilai.js.
    $bisaDiisi = $detnilai->reject(fn ($data) => in_array((string) $data->id_siswa, $terkunci, true))->values();
    $nilaiAwal = $bisaDiisi->map(function ($data, $i) use ($pakaiTujuan, $tujuan, $penilaian) {
        if (! $pakaiTujuan) {
            return old('nilai.'.$i, $data->nilai);
        }
        if (! session()->hasOldInput()) {
            return $data->nilai;
        }
        $rata = \App\Services\RincianNilai::rata($tujuan->map(fn ($tp) => old('tp.'.$i.'.'.$tp->id)));
        $sas = old('sas.'.$i);

        return $penilaian->nilaiAkhir($rata, is_numeric($sas) ? (int) $sas : null);
    });
    $belumDinilai = $nilaiAwal->filter(fn ($n) => $n === null || $n === '')->count();
    $diBawahKriteria = $nilaiAwal->filter(fn ($n) => is_numeric($n) && $n < $kriteria)->count();
    $nomorInput = 0;
@endphp
<x-page-header :judul="'Input Nilai '.$mapel->nama_mapel" icon="icon-[lucide--pencil-line]" :breadcrumb="['Daftar Pelajaran', 'Input Nilai']">
    <a href="{{ route('raport.mapel') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>
<div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Kelas" :nilai="$mapel->kelas->tingkat->nama_tingkat.' - '.$mapel->kelas->nama_kelas" icon="icon-[lucide--school]" warna="bg-violet-100 text-violet-700" />
    <x-stat label="Jumlah Siswa" :nilai="$jml.' Siswa'" icon="icon-[lucide--users-round]" warna="bg-emerald-100 text-emerald-700" />
    <x-stat label="Laki-laki / Perempuan" :nilai="$siswa->where('jenis_kelamin', 'Laki-laki')->count().' / '.$siswa->where('jenis_kelamin', 'Perempuan')->count()" icon="icon-[lucide--venus-and-mars]" warna="bg-sky-100 text-sky-700" />
    <x-stat label="Kriteria" :nilai="$kriteria" icon="icon-[lucide--target]" warna="bg-amber-100 text-amber-700" />
</div>

@if (Session::has('success') && str_starts_with(Session::get('success'), 'Tujuan'))
<div role="alert" class="alert alert-success alert-soft mb-6">
    <span class="icon-[lucide--circle-check] size-5"></span>
    <span>{{ Session::get('success') }}</span>
</div>
@endif

<form action="{{ route('nilai.tujuan', $mapel) }}" method="post" class="mb-6">
    @csrf
    <x-card judul="Tujuan pembelajaran" :keterangan="$pakaiTujuan
        ? 'Nilai akhir = rata-rata nilai TP × '.$penilaian->bobotTp().'% + sumatif akhir semester × '.$penilaian->bobotSas().'%. Deskripsi capaian dibuat dari TP tertinggi dan terendah.'
        : 'Belum ada tujuan pembelajaran semester ini, jadi nilai akhir diisi langsung. Tambahkan tujuan pembelajaran untuk mengisi nilai per TP dan sumatif akhir semester.'">
        @if ($errors->has('baru') || $errors->has('tujuan.*'))
        <div role="alert" class="alert alert-error alert-soft mb-4">
            <span class="icon-[lucide--circle-alert] size-5"></span>
            <span>{{ $errors->first('baru') ?: $errors->first('tujuan.*') }}</span>
        </div>
        @endif
        <div class="space-y-2">
            @foreach ($tujuan as $tp)
            <div class="flex items-center gap-3">
                <span class="badge badge-primary badge-soft w-14 shrink-0">TP{{ $loop->iteration }}</span>
                <input type="text" class="input input-sm w-full" name="tujuan[{{ $tp->id }}]" value="{{ old('tujuan.'.$tp->id, $tp->deskripsi) }}" maxlength="500" aria-label="Tujuan pembelajaran {{ $loop->iteration }}">
                <label class="label shrink-0 text-sm">
                    <input type="checkbox" class="checkbox checkbox-sm checkbox-error" name="hapus[]" value="{{ $tp->id }}"> Hapus
                </label>
            </div>
            @endforeach
            @if ($tujuan->count() < \App\Services\RincianNilai::MAKS_TUJUAN)
            <div class="flex items-center gap-3">
                <span class="badge badge-ghost w-14 shrink-0">Baru</span>
                <input type="text" class="input input-sm w-full" name="baru" value="{{ old('baru') }}" maxlength="500"
                    placeholder="Contoh: menyelesaikan masalah persamaan linear satu variabel" aria-label="Tujuan pembelajaran baru">
            </div>
            @endif
        </div>
        <div class="mt-4 flex justify-end">
            <button type="submit" class="btn btn-sm">
                <span class="icon-[lucide--list-plus] size-4"></span> Simpan tujuan pembelajaran
            </button>
        </div>
    </x-card>
</form>

<form action="{{ route('nilai.store') }}" method="post" data-form-nilai data-kriteria="{{ $kriteria }}"
    @if ($pakaiTujuan) data-bobot-tp="{{ $penilaian->bobotTp() }}" @endif>
    @csrf
    <input type="hidden" name="id_mapel[]" value="{{ $mapel->id_mapel }}">
    <x-card :judul="'Mata Pelajaran '.$mapel->nama_mapel">
        @if ($errors->any() && ! $errors->has('baru') && ! $errors->has('tujuan.*'))
        <div role="alert" class="alert alert-error alert-soft mb-4">
            <span class="icon-[lucide--circle-alert] size-5"></span>
            <span>Nilai belum disimpan. Perbaiki kotak yang ditandai merah, lalu simpan lagi.</span>
        </div>
        @endif

        @if ($bisaDiisi->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm" data-ringkasan>
            <span class="badge badge-error badge-soft"><span data-jumlah="kosong">{{ $belumDinilai }}</span> belum dinilai</span>
            <span class="badge badge-warning badge-soft"><span data-jumlah="kurang">{{ $diBawahKriteria }}</span> di bawah kriteria ({{ $kriteria }})</span>
            <span class="text-base-content/60">dari {{ $bisaDiisi->count() }} siswa. Isi angka bulat 0 sampai 100, kosongkan kalau belum ada nilai. Tekan Enter untuk pindah ke kotak berikutnya. Deskripsi yang dikosongkan dibuat otomatis.</span>
        </div>
        @endif

        <div class="overflow-x-auto rounded-box border border-base-300">
            <table class="table tabel-nilai">
                <thead class="bg-base-200">
                    <tr>
                        <th class="w-14 text-center">No</th>
                        <th>Nama Siswa</th>
                        @if ($pakaiTujuan)
                        @foreach ($tujuan as $tp)
                        <th class="w-24 text-center" title="{{ $tp->deskripsi }}">TP{{ $loop->iteration }}</th>
                        @endforeach
                        <th class="w-24 text-center" title="Sumatif akhir semester">SAS</th>
                        <th class="w-24 text-center">Nilai Akhir</th>
                        @else
                        <th class="w-40 text-center">Nilai Akhir</th>
                        @endif
                        <th class="min-w-64">Deskripsi Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detnilai as $data)
                    @php($nilaiSiswa = $nilaiTp[(string) $data->id_siswa] ?? [])
                    @if (in_array((string) $data->id_siswa, $terkunci, true))
                    {{-- Rapot dikunci: hanya ditampilkan, tidak ikut dikirim. --}}
                    <tr class="bg-base-200/50">
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $data->nama }} <span class="badge badge-ghost badge-sm ml-1"><span class="icon-[lucide--lock] size-3"></span>(rapot dikunci)</span></td>
                        @if ($pakaiTujuan)
                        @foreach ($tujuan as $tp)
                        <td class="text-center tabular-nums">{{ $nilaiSiswa[$tp->id] ?? '-' }}</td>
                        @endforeach
                        <td class="text-center tabular-nums">{{ $data->nilai_sas ?? '-' }}</td>
                        @endif
                        <td class="text-center font-semibold tabular-nums">{{ $data->nilai }}</td>
                        <td class="text-sm text-base-content/70">{{ $data->deskripsi ?? $otomatis[(string) $data->id_siswa] }}</td>
                    </tr>
                    @continue
                    @endif
                    @php($i = $nomorInput++)
                    <tr data-baris>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="font-medium">
                            <input type="hidden" name="id_siswa[{{ $i }}]" value="{{ $data->id_siswa }}">
                            {{ $data->nama }}
                        </td>
                        @if ($pakaiTujuan)
                        @foreach ($tujuan as $tp)
                        <td class="text-center">
                            <div class="inline-flex flex-col items-center">
                                <x-input-nilai :name="'tp['.$i.']['.$tp->id.']'" :value="old('tp.'.$i.'.'.$tp->id, $nilaiSiswa[$tp->id] ?? null)" :kriteria="$kriteria"
                                    :error="$errors->first('tp.'.$i.'.'.$tp->id)" :label="'TP'.$loop->iteration.' '.$data->nama" data-tp class="w-20" />
                            </div>
                        </td>
                        @endforeach
                        <td class="text-center">
                            <div class="inline-flex flex-col items-center">
                                <x-input-nilai :name="'sas['.$i.']'" :value="old('sas.'.$i, $data->nilai_sas)" :kriteria="$kriteria"
                                    :error="$errors->first('sas.'.$i)" :label="'Sumatif akhir semester '.$data->nama" data-sas class="w-20" />
                            </div>
                        </td>
                        <td class="text-center text-lg font-semibold tabular-nums" data-akhir>{{ $nilaiAwal[$i] ?? '-' }}</td>
                        @else
                        <td class="text-center">
                            <div class="inline-flex flex-col items-center">
                                <x-input-nilai :name="'nilai['.$i.']'" :value="old('nilai.'.$i, $data->nilai)" :kriteria="$kriteria"
                                    :error="$errors->first('nilai.'.$i)" :label="'Nilai '.$data->nama" />
                            </div>
                        </td>
                        @endif
                        <td>
                            <textarea class="textarea textarea-sm w-full @error('deskripsi.'.$i) textarea-error @enderror" rows="2" name="deskripsi[{{ $i }}]" maxlength="1000"
                                placeholder="{{ $otomatis[(string) $data->id_siswa] ?? ($pakaiTujuan ? 'Dibuat otomatis setelah nilai TP diisi' : 'Tulis capaian kompetensi siswa') }}"
                                aria-label="Deskripsi capaian {{ $data->nama }}">{{ old('deskripsi.'.$i, $data->deskripsi) }}</textarea>
                            @error('deskripsi.'.$i)
                            <p class="mt-1 text-xs text-error">{{ $message }}</p>
                            @enderror
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($bisaDiisi->isNotEmpty())
        <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
            <button type="submit" class="btn btn-primary">
                <span class="icon-[lucide--save] size-4"></span> Simpan Nilai
            </button>
        </div>
        @endif
    </x-card>
</form>
@endsection
