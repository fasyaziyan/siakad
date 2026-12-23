{{-- Isian pengumuman, dipakai halaman tambah dan ubah. $pengumuman null saat tambah. --}}
@php
    $sasaranLama = old('sasaran', $pengumuman
        ? collect(\App\Models\Pengumuman::SASARAN)->keys()->filter(fn ($k) => $pengumuman->{$k})->values()->all()
        : ['untuk_guru', 'untuk_siswa', 'untuk_ortu']);
@endphp
<div class="grid gap-x-6 md:grid-cols-2">
    <x-input label="Judul" name="judul" :value="old('judul', $pengumuman?->judul)" placeholder="Libur akhir semester" maxlength="150" penuh />
    <x-field label="Isi" name="isi" class="md:col-span-2">
        <textarea name="isi" rows="6" maxlength="5000" @class(['textarea w-full', 'textarea-error' => $errors->has('isi')])
            placeholder="Tulis pengumuman dengan bahasa yang mudah dipahami siswa dan orang tua.">{{ old('isi', $pengumuman?->isi) }}</textarea>
    </x-field>
    <x-field label="Untuk" name="sasaran">
        <div class="flex flex-wrap gap-5 py-2">
            @foreach (\App\Models\Pengumuman::SASARAN as $kolom => $nama)
            <label class="flex items-center gap-2">
                <input type="checkbox" class="checkbox checkbox-sm checkbox-primary" name="sasaran[]" value="{{ $kolom }}" @checked(in_array($kolom, (array) $sasaranLama, true))>
                {{ $nama }}
            </label>
            @endforeach
        </div>
        <p class="label whitespace-normal">{{ app(\App\Services\NotifikasiOrtu::class)->aktif()
            ? 'Orang tua membacanya di akunnya dan mendapat notifikasi. Mengubah isi pengumuman yang sudah tampil tidak mengirim notifikasi lagi.'
            : 'Orang tua membacanya kalau modul akun orang tua dinyalakan.' }}</p>
    </x-field>
    <x-select label="Kelas" name="id_kelas" bantuan="Untuk siswa dan orang tua kelas itu saja. Guru tetap membacanya.">
        <option value="">Semua kelas</option>
        @foreach ($kelas as $k)
        <option value="{{ $k->id_kelas }}" @selected((string) old('id_kelas', $pengumuman?->id_kelas) === (string) $k->id_kelas)>{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}</option>
        @endforeach
    </x-select>
    <x-input type="date" label="Tampil mulai" name="tampil_mulai" :value="old('tampil_mulai', $pengumuman?->tampil_mulai?->toDateString() ?? \App\Support\WaktuSekolah::hariIni()->toDateString())" />
    <x-input type="date" label="Tampil sampai" name="tampil_sampai" :value="old('tampil_sampai', $pengumuman?->tampil_sampai?->toDateString())"
        bantuan="Kosongkan kalau pengumuman terus tampil." />
    <x-input type="date" label="Tanggal kegiatan" name="tanggal_kegiatan" :value="old('tanggal_kegiatan', $pengumuman?->tanggal_kegiatan?->toDateString())"
        bantuan="Isi kalau pengumuman ini juga agenda, misalnya tanggal ujian atau pembagian rapor." />
    <x-field label="Tanda" class="md:col-span-2">
        <label class="label">
            <input type="hidden" name="penting" value="0">
            <input type="checkbox" class="checkbox checkbox-sm" name="penting" value="1" @checked(old('penting', $pengumuman?->penting))>
            Penting (selalu di urutan teratas)
        </label>
    </x-field>
</div>
