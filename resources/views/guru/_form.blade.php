{{--
    Isian data guru, dipakai halaman tambah dan ubah.
    $guru null saat tambah.
--}}
@php
    $nilai = fn (string $kolom) => old($kolom, $guru?->{$kolom});
@endphp
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Nama Lengkap" name="nama_guru" :value="$nilai('nama_guru')" penuh />
    {{-- NIP bukan kunci lagi, jadi bisa dikoreksi. --}}
    <x-input label="NIP" name="nip" :value="$nilai('nip')" inputmode="numeric" bantuan="Kosongkan kalau tidak punya NIP. Guru bisa login dengan NIP atau email." />
    <x-input label="NUPTK" name="nuptk" :value="$nilai('nuptk')" inputmode="numeric" bantuan="16 angka. Boleh kosong." />
    <x-select label="Jenis Kelamin" name="jenis_kelamin">
        <option @selected(! $nilai('jenis_kelamin')) disabled value>Pilih Jenis Kelamin</option>
        <option value="Laki Laki" @selected($nilai('jenis_kelamin') == 'Laki Laki')>Laki Laki</option>
        <option value="Perempuan" @selected($nilai('jenis_kelamin') == 'Perempuan')>Perempuan</option>
    </x-select>
    <x-input label="Telepon" name="telepon" :value="$nilai('telepon')" />
    <x-input label="Tempat Lahir" name="tempat_lahir" :value="$nilai('tempat_lahir')" />
    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="$nilai('tanggal_lahir')" />
    <x-textarea label="Alamat" name="alamat" :value="$nilai('alamat')" penuh rows="2" />
    <x-input label="Agama" name="agama" :value="$nilai('agama')" />
    <x-input label="Pendidikan" name="pendidikan" :value="$nilai('pendidikan')" />
    <x-input label="Email" name="email" type="email" :value="$nilai('email')" penuh />
    <x-field label="Foto" name="foto" class="md:col-span-2">
        @if ($guru)
        <input type="hidden" name="oldfoto" value="{{ $guru->foto }}">
        @endif
        <div class="flex items-center gap-4">
            <div class="avatar">
                <div class="size-20 rounded-2xl bg-base-200">
                    <img class="preview-image" @if ($guru && \App\Support\FotoProfil::url($guru)) src="{{ \App\Support\FotoProfil::url($guru) }}" alt="{{ $guru->nama_guru }}" @else alt="" @endif>
                </div>
            </div>
            <input type="file" name="foto" accept="image/*" @class(['file-input w-full max-w-md', 'file-input-error' => $errors->has('foto')])>
        </div>
    </x-field>
</div>
