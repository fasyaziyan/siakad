{{-- Isian ekstrakurikuler, dipakai halaman tambah dan ubah. $ekstrakurikuler null saat tambah. --}}
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Nama Kegiatan" name="nama" :value="old('nama', $ekstrakurikuler?->nama)" placeholder="Pramuka" penuh />
    <x-select label="Pembina" name="id_pembina" bantuan="Pembina mengisi predikat dan keterangan anggotanya selama jadwal input nilai aktif.">
        <option value="">Belum ada pembina</option>
        @foreach ($guru as $g)
        <option value="{{ $g->id_guru }}" @selected((string) old('id_pembina', $ekstrakurikuler?->id_pembina) === (string) $g->id_guru)>{{ $g->nama_guru }}</option>
        @endforeach
    </x-select>
    <x-field label="Jenis" class="md:col-span-2">
        <label class="label">
            <input type="hidden" name="wajib" value="0">
            <input type="checkbox" class="checkbox checkbox-sm" name="wajib" value="1" @checked(old('wajib', $ekstrakurikuler?->wajib))>
            Wajib diikuti semua siswa (misalnya Pramuka)
        </label>
    </x-field>
</div>
