{{-- Isian mapel, dipakai halaman tambah dan ubah. $mapel null saat tambah. --}}
<div class="grid gap-x-6 md:grid-cols-2">
    @if ($mapel)
    <x-input label="ID Mapel" name="id_mapel" :value="$mapel->id_mapel" disabled penuh />
    @endif
    <x-select label="Mata Pelajaran" name="id_mata_pelajaran" bantuan="Dipilih dari katalog Mata Pelajaran.">
        <option disabled @selected(! old('id_mata_pelajaran', $mapel?->id_mata_pelajaran))>Pilih Mata Pelajaran</option>
        @foreach ($mataPelajaran as $data)
        <option value="{{ $data->id }}" @selected(old('id_mata_pelajaran', $mapel?->id_mata_pelajaran) == $data->id)>{{ $data->kode }} · {{ $data->nama }}</option>
        @endforeach
    </x-select>
    <x-select label="Kelas" name="id_kelas">
        <option disabled @selected(! old('id_kelas', $mapel?->id_kelas))>Pilih Kelas</option>
        @foreach ($kelas as $data)
        <option value="{{ $data->id_kelas }}" @selected(old('id_kelas', $mapel?->id_kelas) == $data->id_kelas)>{{ $data->tingkat->nama_tingkat }} {{ $data->nama_kelas }}</option>
        @endforeach
    </x-select>
    <x-select label="Guru Pengajar" name="id_guru" class="js-example-basic-single" penuh>
        <option disabled @selected(! old('id_guru', $mapel?->id_guru))>Pilih Guru</option>
        @foreach ($guru as $data)
        <option value="{{ $data->id_guru }}" @selected(old('id_guru', $mapel?->id_guru) == $data->id_guru)>{{ $data->nama_guru }}</option>
        @endforeach
    </x-select>
</div>
