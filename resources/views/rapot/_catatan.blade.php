{{--
    Catatan wali kelas dan absensi di bawah tabel nilai. $bisa_ubah false:
    hanya dilihat. Bagian yang dimatikan di Pengaturan Rapor tidak tampil.
    $presensi_otomatis true: angka ketidakhadiran dihitung dari presensi
    harian, jadi tidak bisa diketik.
--}}
@php($presensi_otomatis = $presensi_otomatis ?? false)
@if ($rapor->pakai('catatan_wali') || $rapor->pakai('presensi'))
<div class="mt-6 grid gap-x-6 md:grid-cols-3">
    @if ($rapor->pakai('catatan_wali'))
    <x-field label="Catatan Wali Kelas" class="md:col-span-3">
        <textarea class="textarea w-full" rows="3" name="keterangan" @disabled(! $bisa_ubah)>{{ $catatan?->keterangan }}</textarea>
    </x-field>
    @endif
    @if ($rapor->pakai('presensi'))
    @foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alfa'] as $kolom => $judul)
    <x-field :label="$judul">
        <label class="input w-full">
            <input type="text" class="text-center" name="{{ $kolom }}" value="{{ $catatan?->{$kolom} }}" autocomplete="off" @disabled(! $bisa_ubah || $presensi_otomatis)>
            <span class="text-xs text-base-content/50">hari</span>
        </label>
    </x-field>
    @endforeach
    @if ($presensi_otomatis)
    <p class="text-xs text-base-content/60 md:col-span-3">Sakit, izin dan alfa dihitung dari presensi harian semester ini.</p>
    @endif
    @endif
</div>
@endif
