{{-- Pilihan semester di halaman rapot wali kelas dan admin. --}}
@if (! $siswa->isAktif())
<div role="alert" class="alert alert-soft mb-6">
    <span class="icon-[lucide--graduation-cap] size-5"></span>
    <span>{{ $siswa->nama }} sudah {{ strtolower($siswa->namaStatus()) }}@if ($siswa->tanggal_keluar) pada {{ $siswa->tanggal_keluar->format('d-m-Y') }}@endif.@if ($siswa->keterangan_keluar) Keterangan: {{ $siswa->keterangan_keluar }}.@endif
    Rapotnya hanya bisa dilihat dan dicetak.</span>
</div>
@endif
@if ($daftar_semester->count() > 1)
<div class="mb-6 flex flex-wrap items-center gap-2">
    <span class="mr-1 text-sm text-base-content/60">Semester:</span>
    @foreach ($daftar_semester as $item)
    <a href="{{ route($rute, ['siswa' => $siswa->id_siswa, 'kuri' => $item->id_kuri]) }}"
        class="btn btn-sm {{ $item->id_kuri === $id_kuri ? 'btn-primary' : 'btn-outline border-base-300' }}">
        {{ $item->tahunAjaran() }} {{ $item->namaSemester() }} ({{ $item->namaTingkat() }} - {{ $item->namaKelas() }})
    </a>
    @endforeach
</div>
@endif
