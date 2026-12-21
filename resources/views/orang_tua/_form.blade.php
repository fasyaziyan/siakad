{{-- Isian akun orang tua, dipakai halaman tambah dan ubah. $orangTua null saat tambah. --}}
@php
    $anakLama = collect(old('anak', $orangTua?->anak->pluck('id_siswa')->all() ?? []))->map(fn ($id) => (string) $id)->all();
@endphp
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Nama orang tua atau wali" name="nama" :value="old('nama', $orangTua?->nama)" placeholder="Siti Aminah" />
    <x-input label="Nomor HP" name="telepon" :value="old('telepon', $orangTua?->telepon)" placeholder="081234567890" inputmode="tel"
        bantuan="Dipakai untuk login. Satu nomor hanya untuk satu akun." />
    <x-field label="Anak" name="anak" class="md:col-span-2">
        <select @class(['textarea h-56 w-full', 'textarea-error' => $errors->has('anak') || $errors->has('anak.*')]) name="anak[]" multiple aria-label="Pilih anak">
            @foreach ($siswa as $s)
            <option value="{{ $s->id_siswa }}" @selected(in_array((string) $s->id_siswa, $anakLama, true))>{{ $s->nama }} · {{ $s->kelas?->tingkat?->nama_tingkat }}-{{ $s->kelas?->nama_kelas }} · NISN {{ $s->nisn }}</option>
            @endforeach
        </select>
        <p class="label whitespace-normal">Tahan Ctrl (atau Cmd) untuk memilih beberapa anak, misalnya kakak beradik.</p>
    </x-field>
    @if ($orangTua)
    <x-field label="Status" class="md:col-span-2">
        <label class="label">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" class="checkbox checkbox-sm" name="aktif" value="1" @checked(old('aktif', $orangTua->aktif))>
            Aktif (bisa login)
        </label>
    </x-field>
    @endif
</div>
