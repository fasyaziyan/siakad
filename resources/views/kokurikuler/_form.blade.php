{{-- Isian kegiatan kokurikuler, dipakai halaman tambah dan ubah. $kokurikuler null saat tambah. --}}
@php
    $kelasTerpilih = collect(old('kelas', $kokurikuler?->kelas->pluck('id_kelas')->all() ?? []))->map(fn ($id) => (string) $id)->all();
    $dimensiTerpilih = old('dimensi', $kokurikuler?->dimensi ?? []);
@endphp
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Nama Kegiatan" name="nama" :value="old('nama', $kokurikuler?->nama)" placeholder="Gerakan Sekolah Hijau" penuh />
    <x-input label="Tema" name="tema" :value="old('tema', $kokurikuler?->tema)" placeholder="Gaya hidup berkelanjutan" />
    <x-select label="Semester" name="id_kuri">
        @foreach ($kurikulum as $k)
        <option value="{{ $k->id_kuri }}" @selected((string) old('id_kuri', $kokurikuler?->id_kuri ?? $kuriSekarang) === (string) $k->id_kuri)>{{ $k->tahun_ajaran }} {{ $k->semester }}</option>
        @endforeach
    </x-select>
    <x-select label="Koordinator" name="id_koordinator" bantuan="Koordinator mengisi capaian siswa selama jadwal input nilai aktif.">
        <option value="">Belum ada koordinator</option>
        @foreach ($guru as $g)
        <option value="{{ $g->id_guru }}" @selected((string) old('id_koordinator', $kokurikuler?->id_koordinator) === (string) $g->id_guru)>{{ $g->nama_guru }}</option>
        @endforeach
    </x-select>
    <x-field label="Kelas peserta" name="kelas" class="md:col-span-2">
        <div class="flex flex-wrap gap-x-6 gap-y-2">
            @foreach ($kelas as $k)
            <label class="label">
                <input type="checkbox" class="checkbox checkbox-sm" name="kelas[]" value="{{ $k->id_kelas }}" @checked(in_array((string) $k->id_kelas, $kelasTerpilih, true))>
                {{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}
            </label>
            @endforeach
        </div>
    </x-field>
    <x-field label="Dimensi yang dinilai" name="dimensi" class="md:col-span-2"
        :bantuan="$madrasah ? 'Delapan dimensi profil lulusan, ditambah Panca Cinta untuk madrasah.' : 'Delapan dimensi profil lulusan.'">
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($dimensi as $kode => $nama)
            <label class="label">
                <input type="checkbox" class="checkbox checkbox-sm" name="dimensi[]" value="{{ $kode }}" @checked(in_array($kode, $dimensiTerpilih, true))>
                {{ $nama }}
            </label>
            @endforeach
        </div>
    </x-field>
</div>
