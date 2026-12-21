@extends('layout.master')
@section('title', 'Siakad | Terbitkan Tagihan')
@section('content')
<x-page-header judul="Terbitkan Tagihan" icon="icon-[lucide--file-plus-2]" :breadcrumb="['Keuangan', 'Terbitkan Tagihan']"
    keterangan="Buat tagihan untuk semua siswa aktif, beberapa kelas atau siswa tertentu. Siswa yang sudah punya tagihan yang sama dilewati." />

@include('layout._pesan')

@if ($jenis->isEmpty())
<x-card class="max-w-3xl">
    <p class="text-base-content/70">Belum ada jenis tagihan yang aktif.</p>
    <a href="{{ route('keuangan.jenis.create') }}" class="btn btn-primary mt-4">Tambah jenis tagihan</a>
</x-card>
@else
<form action="{{ route('keuangan.terbitkan.simpan') }}" method="post" id="form-terbit">
    @csrf
    <x-card class="max-w-4xl">
        <div class="grid gap-x-6 md:grid-cols-2">
            <x-select label="Jenis tagihan" name="jenis_tagihan_id" id="jenis">
                @foreach ($jenis as $j)
                <option value="{{ $j->id }}" data-periode="{{ $j->periode }}" data-nominal="{{ $j->nominal }}" @selected((string) old('jenis_tagihan_id') === (string) $j->id)>{{ $j->nama }} ({{ $j->namaPeriode() }})</option>
                @endforeach
            </x-select>
            <x-input label="Nominal per siswa" name="nominal" id="nominal" inputmode="numeric" :value="old('nominal', $jenis->first()->nominal ?: '')" placeholder="150.000"
                bantuan="Diisi dari nominal bawaan jenis tagihan, boleh diubah." />

            <div data-untuk="bulanan" class="contents">
                <x-input type="month" label="Bulan mulai" name="bulan_mulai" :value="old('bulan_mulai', $bulan->format('Y-m'))" />
                <x-input type="month" label="Bulan sampai" name="bulan_sampai" :value="old('bulan_sampai', $bulan->format('Y-m'))"
                    bantuan="Paling banyak 12 bulan sekali terbit, misalnya Juli sampai Desember." />
                <x-input type="number" label="Jatuh tempo tiap bulan, tanggal" name="jatuh_tempo_hari" :value="old('jatuh_tempo_hari', 10)" min="1" max="31"
                    bantuan="Kosongkan kalau tidak ada jatuh tempo." />
            </div>
            <div data-untuk="sekali" class="contents">
                <x-input label="Nama tagihan" name="nama" :value="old('nama')" maxlength="100" placeholder="Daftar ulang 2027/2028"
                    bantuan="Kosongkan untuk memakai nama jenis tagihan." />
                <x-input type="date" label="Jatuh tempo" name="jatuh_tempo" :value="old('jatuh_tempo')" />
            </div>

            <x-field label="Untuk" name="sasaran" class="md:col-span-2">
                <div class="flex flex-wrap gap-5 py-2">
                    @foreach (['semua' => 'Semua siswa aktif', 'kelas' => 'Kelas tertentu', 'siswa' => 'Siswa tertentu'] as $kunci => $nama)
                    <label class="flex items-center gap-2">
                        <input type="radio" class="radio radio-sm radio-primary" name="sasaran" value="{{ $kunci }}" @checked(old('sasaran', 'kelas') === $kunci)>
                        {{ $nama }}
                    </label>
                    @endforeach
                </div>
            </x-field>

            <x-field label="Kelas" name="kelas" class="md:col-span-2" data-sasaran="kelas">
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach ($kelas as $k)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" class="checkbox checkbox-sm" name="kelas[]" value="{{ $k->id_kelas }}" @checked(in_array($k->id_kelas, (array) old('kelas', []), true))>
                        {{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}
                    </label>
                    @endforeach
                </div>
            </x-field>

            <x-field label="Siswa" name="siswa" class="md:col-span-2" data-sasaran="siswa" bantuan="Tahan Ctrl (atau Cmd) untuk memilih beberapa siswa.">
                <select name="siswa[]" multiple size="10" class="select h-auto w-full" aria-label="Siswa">
                    @foreach ($kelas as $k)
                    @if ($siswa->has($k->id_kelas))
                    <optgroup label="{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}">
                        @foreach ($siswa[$k->id_kelas] as $s)
                        <option value="{{ $s->id_siswa }}" @selected(in_array($s->id_siswa, (array) old('siswa', []), true))>{{ $s->nama }} ({{ $s->nisn }})</option>
                        @endforeach
                    </optgroup>
                    @endif
                    @endforeach
                </select>
            </x-field>
        </div>
        <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
            <a href="{{ route('keuangan.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Terbitkan</button>
        </div>
    </x-card>
</form>
<script type="module">
    const form = document.getElementById('form-terbit');
    const jenis = document.getElementById('jenis');
    const nominal = document.getElementById('nominal');
    const atur = (gantiNominal) => {
        const pilih = jenis.selectedOptions[0];
        form.querySelectorAll('[data-untuk]').forEach(el => {
            const tampil = el.dataset.untuk === pilih.dataset.periode;
            el.querySelectorAll('fieldset').forEach(f => f.hidden = ! tampil);
            el.querySelectorAll('input').forEach(i => i.disabled = ! tampil);
        });
        if (gantiNominal && Number(pilih.dataset.nominal) > 0) {
            nominal.value = Number(pilih.dataset.nominal).toLocaleString('id-ID');
        }
        const sasaran = form.querySelector('[name=sasaran]:checked')?.value;
        form.querySelectorAll('[data-sasaran]').forEach(el => el.hidden = el.dataset.sasaran !== sasaran);
    };
    jenis.addEventListener('change', () => atur(true));
    form.querySelectorAll('[name=sasaran]').forEach(r => r.addEventListener('change', () => atur(false)));
    atur(false);
</script>
@endif
@endsection
