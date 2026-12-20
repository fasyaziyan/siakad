{{--
    Identitas siswa di atas rapot: NISN, nama, kelas dan semester.
    $label berisi tingkat, kelas, semester. $hidden mengirim id_siswa, id_kelas
    dan id_kuri untuk simpan catatan wali.
--}}
<x-card class="mb-6">
    <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">NISN</dt>
            <dd class="mt-1 font-semibold">{{ $siswa->nisn }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Nama Siswa</dt>
            <dd class="mt-1 font-semibold">{{ $siswa->nama }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Kelas</dt>
            <dd class="mt-1 font-semibold">{{ $label['tingkat'] }} - {{ $label['kelas'] }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">Semester</dt>
            <dd class="mt-1 font-semibold">{{ $label['semester'] }}</dd>
        </div>
    </dl>
    @if ($hidden ?? false)
    <input type="hidden" name="id_siswa" value="{{ $siswa->id_siswa }}">
    <input type="hidden" name="id_kelas" value="{{ $siswa->id_kelas }}">
    <input type="hidden" name="id_kuri" value="{{ $id_kuri }}">
    @endif
</x-card>
