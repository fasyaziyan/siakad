{{--
    Isian kurikulum: tahun ajaran (dua kotak tahun) dan semester.
    $terkunci true: kurikulum sudah dipakai, isian tidak bisa diubah.
--}}
<div class="grid gap-x-6 md:grid-cols-2">
    <x-field label="Tahun Ajaran">
        <div class="flex items-center gap-2">
            <input @class(['input w-full', 'input-error' => $errors->has('tahun_ajaran1')]) autocomplete="off" name="tahun_ajaran1" inputmode="numeric" placeholder="2026" value="{{ $tahun_ajaran1 }}" @disabled($terkunci) aria-label="Tahun awal">
            <span class="text-base-content/50">/</span>
            <input @class(['input w-full', 'input-error' => $errors->has('tahun_ajaran2')]) autocomplete="off" name="tahun_ajaran2" inputmode="numeric" placeholder="2027" value="{{ $tahun_ajaran2 }}" @disabled($terkunci) aria-label="Tahun akhir">
        </div>
        @error('tahun_ajaran1')
        <p class="text-sm text-error">{{ $message }}</p>
        @enderror
        @error('tahun_ajaran2')
        <p class="text-sm text-error">{{ $message }}</p>
        @enderror
    </x-field>
    <x-select label="Semester" name="semester" :disabled="$terkunci">
        <option disabled @selected(! $semester)>Pilih Semester</option>
        <option value="Ganjil" @selected($semester == 'Ganjil')>Semester Ganjil (I)</option>
        <option value="Genap" @selected($semester == 'Genap')>Semester Genap (II)</option>
    </x-select>
</div>
