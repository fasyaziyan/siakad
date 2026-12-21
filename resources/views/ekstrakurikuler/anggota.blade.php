@extends('layout.master')
@section('title', 'Siakad | Anggota Ekstrakurikuler')
@section('content')
<x-page-header :judul="'Anggota '.$ekstrakurikuler->nama" icon="icon-[lucide--tent]" :breadcrumb="['Ekstrakurikuler', $ekstrakurikuler->nama]"
    keterangan="Siswa aktif yang ikut di semester berjalan. Predikat dan keterangan tampil di rapor.">
    <a href="{{ $admin ? route('ekskul.index') : route('ekskul.saya') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
</x-page-header>

@include('layout._pesan')

@unless ($bolehUbah)
<div role="alert" class="alert alert-warning alert-soft mb-6">
    <span class="icon-[lucide--calendar-x] size-5"></span>
    <span>Jadwal input nilai sedang ditutup, jadi anggota dan nilainya hanya bisa dilihat.</span>
</div>
@endunless

<div class="grid gap-6 xl:grid-cols-3">
    <form action="{{ route('ekskul.simpan_anggota', $ekstrakurikuler) }}" method="post" class="xl:col-span-2">
        @csrf
        <x-card :judul="$anggota->count().' anggota'" :padding="false">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th class="w-40">Predikat</th>
                            <th>Keterangan</th>
                            <th class="w-20 text-center">Keluar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($anggota as $a)
                        @php($kunci = in_array((string) $a->id_siswa, $terkunci, true))
                        <tr @class(['bg-base-200/50' => $kunci])>
                            <td class="font-medium">
                                {{ $a->nama }}
                                @if ($kunci)
                                <span class="badge badge-ghost badge-sm ml-1"><span class="icon-[lucide--lock] size-3"></span>(rapot dikunci)</span>
                                @endif
                            </td>
                            <td>{{ $a->nama_tingkat }} - {{ $a->nama_kelas }}</td>
                            @if ($kunci || ! $bolehUbah)
                            <td>{{ $a->namaPredikat() ?? '-' }}</td>
                            <td class="text-sm">{{ $a->keterangan }}</td>
                            <td></td>
                            @else
                            <td>
                                <select class="select select-sm w-full" name="predikat[{{ $a->id }}]" aria-label="Predikat {{ $a->nama }}">
                                    <option value="">Belum dinilai</option>
                                    @foreach (\App\Models\Ekstrakurikuler::PREDIKAT as $kode => $nama)
                                    <option value="{{ $kode }}" @selected(old('predikat.'.$a->id, $a->predikat) === $kode)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" class="input input-sm w-full" name="keterangan[{{ $a->id }}]" maxlength="500"
                                    value="{{ old('keterangan.'.$a->id, $a->keterangan) }}" placeholder="Contoh: aktif dan disiplin dalam latihan"
                                    aria-label="Keterangan {{ $a->nama }}">
                            </td>
                            <td class="text-center">
                                <input type="checkbox" class="checkbox checkbox-sm checkbox-error" name="hapus[]" value="{{ $a->id }}" aria-label="Keluarkan {{ $a->nama }}">
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-base-content/60">Belum ada anggota semester ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($bolehUbah && $anggota->isNotEmpty())
            <div class="flex justify-end border-t border-base-300 p-4">
                <button type="submit" class="btn btn-primary"><span class="icon-[lucide--save] size-4"></span> Simpan</button>
            </div>
            @endif
        </x-card>
    </form>

    @if ($bolehUbah && $ekstrakurikuler->aktif)
    <form action="{{ route('ekskul.tambah_anggota', $ekstrakurikuler) }}" method="post">
        @csrf
        <x-card judul="Tambah anggota" keterangan="Pilih satu kelas untuk menambahkan semua siswanya, atau pilih siswa satu per satu.">
            <x-select label="Satu kelas sekaligus" name="kelas">
                <option value="">Tidak memakai kelas</option>
                @foreach ($kelas as $k)
                <option value="{{ $k->id_kelas }}">{{ $k->tingkat?->nama_tingkat }} - {{ $k->nama_kelas }}</option>
                @endforeach
            </x-select>
            <x-field label="Siswa">
                <select class="textarea h-48 w-full" name="siswa[]" multiple aria-label="Pilih siswa">
                    @foreach ($calon as $s)
                    <option value="{{ $s->id_siswa }}">{{ $s->kelas?->tingkat?->nama_tingkat }}-{{ $s->kelas?->nama_kelas }} · {{ $s->nama }}</option>
                    @endforeach
                </select>
                <p class="label whitespace-normal">Tahan Ctrl (atau Cmd) untuk memilih beberapa siswa.</p>
            </x-field>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="btn btn-primary btn-sm"><span class="icon-[lucide--user-plus] size-4"></span> Tambahkan</button>
            </div>
        </x-card>
    </form>
    @endif
</div>
@endsection
