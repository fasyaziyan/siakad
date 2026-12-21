@extends('layout.master')
@section('title', 'Siakad | Pengaturan Rapor')
@section('content')
<x-page-header judul="Pengaturan Rapor" icon="icon-[lucide--file-cog]" :breadcrumb="['Pengaturan', 'Rapor']" />

@include('layout._pesan')

<form action="{{ route('pengaturan-rapor.update') }}" method="post">
    @csrf
    <div class="grid max-w-4xl gap-6">
        <x-card judul="Komponen rapor" keterangan="Bagian yang dimatikan tidak tampil di halaman rapor maupun cetakannya. Datanya tetap tersimpan.">
            <div class="grid gap-3 md:grid-cols-2">
                <label class="flex items-center gap-3 text-base-content/60">
                    <input type="checkbox" class="checkbox checkbox-sm" checked disabled>
                    Intrakurikuler (nilai akhir dan capaian kompetensi)
                </label>
                @foreach (\App\Support\PengaturanRapor::KOMPONEN as $kunci => $judul)
                <label class="flex items-center gap-3">
                    <input type="checkbox" class="checkbox checkbox-sm checkbox-primary" name="komponen[{{ $kunci }}]" value="1"
                        @checked(old('komponen.'.$kunci, $errors->any() ? false : $rapor->pakai($kunci)))>
                    {{ $judul }}
                </label>
                @endforeach
            </div>
        </x-card>

        <x-card judul="Cetak rapor" keterangan="Kop, kepala sekolah dan NIP-nya diambil dari Identitas Sekolah.">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-select label="Ukuran kertas" name="kertas">
                    @foreach (\App\Support\PengaturanRapor::KERTAS as $kunci => $judul)
                    <option value="{{ $kunci }}" @selected(old('kertas', $rapor->kertas()) === $kunci)>{{ $judul }}</option>
                    @endforeach
                </x-select>
                <x-input label="Tempat tanda tangan" name="tempat" :value="old('tempat', $rapor->tempat())" placeholder="Contoh: Kediri"
                    bantuan="Ditulis di atas tanda tangan, diikuti tanggal rapor." />
            </div>
            <div class="mt-2">
                <div class="mb-2 text-sm font-medium">Kolom tambahan di tabel intrakurikuler</div>
                <div class="flex flex-wrap gap-6">
                    @foreach (\App\Support\PengaturanRapor::KOLOM as $kunci => $judul)
                    <label class="flex items-center gap-3">
                        <input type="checkbox" class="checkbox checkbox-sm checkbox-primary" name="kolom[{{ $kunci }}]" value="1"
                            @checked(old('kolom.'.$kunci, $errors->any() ? false : $rapor->kolom($kunci)))>
                        {{ $judul }}
                    </label>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-base-content/60">Format Kurikulum Merdeka hanya memuat nilai akhir dan capaian kompetensi. Centang kalau sekolah masih ingin mencetak kriteria atau predikat.</p>
            </div>
        </x-card>

        <x-card judul="Rapor setelah lulus" keterangan="Siswa yang lulus atau keluar, dan orang tuanya, masih bisa membuka dan mencetak rapor yang sudah terbit. Halaman lain tertutup untuk mereka.">
            <div class="grid gap-x-6 md:grid-cols-2">
                <x-select label="Bisa dibuka selama" name="akses_lulus" bantuan="Dihitung dari tanggal lulus atau keluar. Admin dan wali kelas tetap bisa mencetak rapor kapan saja.">
                    @foreach (\App\Support\PengaturanRapor::AKSES_LULUS as $bulan => $judul)
                    <option value="{{ $bulan }}" @selected((int) old('akses_lulus', $rapor->aksesLulus()) === $bulan)>{{ $judul }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </x-card>
    </div>
</form>
@endsection
