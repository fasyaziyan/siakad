{{-- Pilihan semester di halaman rapot wali kelas dan admin. --}}
@if ($daftar_semester->count() > 1)
<div class="grid-margin stretch-card">
    <div class="card">
        <div class="card-body py-3">
            <span class="mr-2">Semester:</span>
            @foreach ($daftar_semester as $item)
            <a href="{{ route($rute, ['siswa' => $siswa->nisn, 'kuri' => $item->id_kuri]) }}"
                class="btn btn-sm {{ $item->id_kuri === $id_kuri ? 'btn-primary' : 'btn-outline-primary' }} mr-1 mb-1">
                {{ $item->tahunAjaran() }} {{ $item->namaSemester() }} ({{ $item->namaTingkat() }} - {{ $item->namaKelas() }})
            </a>
            @endforeach
        </div>
    </div>
</div>
@endif
