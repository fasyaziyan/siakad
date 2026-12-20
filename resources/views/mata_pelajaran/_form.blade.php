{{-- Isian mata pelajaran, dipakai halaman tambah dan ubah. $mataPelajaran null saat tambah. --}}
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Nama Mata Pelajaran" name="nama" :value="old('nama', $mataPelajaran?->nama)" placeholder="Matematika" penuh />
    <x-input label="Kode" name="kode" :value="old('kode', $mataPelajaran?->kode)" placeholder="MTK"
        bantuan="Kode singkat untuk rapor dan impor nilai. Kosongkan untuk dibuat otomatis dari nama." />
    <x-select label="Kelompok" name="kelompok">
        @foreach (\App\Models\MataPelajaran::KELOMPOK as $kode => $nama)
        <option value="{{ $kode }}" @selected(old('kelompok', $mataPelajaran?->kelompok ?? 'umum') === $kode)>{{ $nama }}</option>
        @endforeach
    </x-select>
    <x-input label="Urutan di rapor" name="urutan" type="number" min="0" max="9999" :value="old('urutan', $mataPelajaran?->urutan ?? $urutan ?? null)"
        bantuan="Angka kecil tampil lebih dulu di rapor." />
    <x-input label="Kriteria ketercapaian" name="kriteria" type="number" min="0" max="100" :value="old('kriteria', $mataPelajaran?->kriteria)"
        :placeholder="\App\Support\Penilaian::untuk()->kriteria()"
        bantuan="Kosongkan untuk memakai kriteria bawaan sekolah (Pengaturan → Penilaian)." />
</div>
