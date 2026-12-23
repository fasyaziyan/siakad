{{-- Isian kelas, dipakai halaman tambah dan ubah. $kelas null saat tambah. --}}
<div class="grid gap-x-6 md:grid-cols-2">
    @if ($kelas)
    <x-input label="ID Kelas" name="id_kelas" :value="$kelas->id_kelas" disabled penuh />
    @endif
    <x-input label="Nama Kelas" name="nama_kelas" :value="old('nama_kelas', $kelas?->nama_kelas)" />
    <x-select label="Tingkatan" name="id_tingkat">
        <option disabled @selected(! old('id_tingkat', $kelas?->id_tingkat))>Pilih Tingkatan</option>
        @foreach ($tingkat as $item)
        <option value="{{ $item->id_tingkat }}" @selected(old('id_tingkat', $kelas?->id_tingkat) == $item->id_tingkat)>{{ $item->nama_tingkat }}</option>
        @endforeach
    </x-select>
    <x-select label="Wali Kelas" name="id_wali" class="js-example-basic-single">
        <option disabled @selected(! old('id_wali', $kelas?->id_wali))>Pilih Wali Kelas</option>
        @foreach ($guru as $data)
        <option value="{{ $data->id_guru }}" @selected(old('id_wali', $kelas?->id_wali) == $data->id_guru)>{{ $data->nama_guru }}</option>
        @endforeach
    </x-select>
    @if ($kelas && $semester_terkunci)
    {{-- Kelas sudah punya nilai: semester diganti lewat halaman Akhir Semester. --}}
    <x-field label="Tahun Ajaran" name="id_kuri">
        <input type="hidden" name="id_kuri" value="{{ $kelas->id_kuri }}">
        <select class="select w-full" disabled>
            @foreach ($kurikulum as $data)
            @if ($data->id_kuri == $kelas->id_kuri)
            <option selected>Semester {{ $data->semester }} {{ $data->tahun_ajaran }}</option>
            @endif
            @endforeach
        </select>
        <p class="label whitespace-normal">Kelas ini sudah punya nilai. Ganti semester lewat <a class="link link-primary" href="{{ route('semester.index') }}">Akhir Semester</a>.</p>
    </x-field>
    @else
    <x-select label="Tahun Ajaran" name="id_kuri" class="js-example-basic-single">
        <option disabled @selected(! old('id_kuri', $kelas?->id_kuri))>Pilih Tahun Ajaran</option>
        @foreach ($kurikulum as $data)
        <option value="{{ $data->id_kuri }}" @selected(old('id_kuri', $kelas?->id_kuri) == $data->id_kuri)>Semester {{ $data->semester }} {{ $data->tahun_ajaran }}</option>
        @endforeach
    </x-select>
    @endif
</div>
