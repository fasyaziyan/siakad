{{--
    Isian data siswa, dipakai halaman tambah dan ubah. $siswa null saat tambah.
    Saat ubah, kelas tidak diisi di sini: kelas diubah lewat Pindah kelas,
    supaya riwayat rapot tercatat.
--}}
@php
    $nilai = fn (string $kolom) => old($kolom, $siswa?->{$kolom});
@endphp
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Nama Siswa" name="nama" :value="$nilai('nama')" penuh />
    {{-- NISN bukan kunci lagi, jadi bisa dikoreksi. --}}
    <x-input label="NISN" name="nisn" :value="$nilai('nisn')" inputmode="numeric" bantuan="10 angka. Dipakai siswa untuk login." />
    <x-input label="NIS" name="nis" :value="$nilai('nis')" bantuan="Nomor induk sekolah. Boleh kosong." />
    <x-input label="NIK" name="nik" :value="$nilai('nik')" inputmode="numeric" autocomplete="off" bantuan="16 angka sesuai Kartu Keluarga. Disimpan terenkripsi." />
    <x-input label="Tanggal Masuk" name="tanggal_masuk" type="date" :value="old('tanggal_masuk', $siswa?->tanggal_masuk?->format('Y-m-d'))" />
    <x-select label="Jenis Kelamin" name="jenis_kelamin">
        <option @selected(! $nilai('jenis_kelamin')) disabled value>Pilih Jenis Kelamin</option>
        <option value="Laki Laki" @selected($nilai('jenis_kelamin') == 'Laki Laki')>Laki Laki</option>
        <option value="Perempuan" @selected($nilai('jenis_kelamin') == 'Perempuan')>Perempuan</option>
    </x-select>
    <x-input label="Agama" name="agama" :value="$nilai('agama')" />
    <x-input label="Tempat Lahir" name="tempat_lahir" :value="$nilai('tempat_lahir')" />
    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="$nilai('tanggal_lahir')" />
    <x-textarea label="Alamat" name="alamat" :value="$nilai('alamat')" penuh rows="2" />
    <x-input label="Telepon" name="telepon" :value="$nilai('telepon')" />
    <x-input label="Email" name="email" type="email" :value="$nilai('email')" />
    <x-input label="Nama Ayah" name="nama_ayah" :value="$nilai('nama_ayah')" />
    <x-input label="Nama Ibu" name="nama_ibu" :value="$nilai('nama_ibu')" />
    <x-input label="HP Orang Tua/Wali" name="telepon_ortu" :value="$nilai('telepon_ortu')" inputmode="tel" bantuan="Untuk kabar sekolah dan akun orang tua nanti." />

    @if ($siswa)
    <x-field label="Kelas" class="md:col-span-2">
        <div class="join w-full">
            <input type="text" class="input join-item w-full" disabled
                value="{{ $siswa->isAktif() ? '' : $siswa->namaStatus().', kelas terakhir ' }}{{ $siswa->kelas?->tingkat?->nama_tingkat }} {{ $siswa->kelas?->nama_kelas }}">
            @if ($siswa->isAktif())
            <a href="{{ route('siswa.pindah', $siswa->id_siswa) }}" class="btn join-item">
                <span class="icon-[lucide--arrow-right-left] size-4"></span> Pindah kelas
            </a>
            @endif
            <a href="{{ route('siswa.status', $siswa->id_siswa) }}" class="btn join-item">
                <span class="icon-[lucide--graduation-cap] size-4"></span> Lulus/Keluar
            </a>
        </div>
    </x-field>
    @else
    <x-select label="Kelas" name="id_kelas" penuh>
        <option @selected(! old('id_kelas')) disabled>Pilih Kelas</option>
        @foreach ($kelas as $data)
        <option value="{{ $data->id_kelas }}" @selected(old('id_kelas') == $data->id_kelas)>{{ $data->tingkat->nama_tingkat }} - {{ $data->nama_kelas }}</option>
        @endforeach
    </x-select>
    @endif

    <x-field label="Foto" name="foto" class="md:col-span-2">
        @if ($siswa)
        <input type="hidden" name="oldfoto" value="{{ $siswa->foto }}">
        @endif
        <div class="flex items-center gap-4">
            <div class="avatar">
                <div class="size-20 rounded-2xl bg-base-200">
                    <img class="preview-image" @if ($siswa?->foto && basename($siswa->foto) !== 'default.png') src="{{ asset('img/siswa/' . $siswa->foto) }}" alt="{{ $siswa->nama }}" @else alt="" @endif>
                </div>
            </div>
            <input type="file" name="foto" accept="image/*" @class(['file-input w-full max-w-md', 'file-input-error' => $errors->has('foto')])>
        </div>
    </x-field>
</div>
