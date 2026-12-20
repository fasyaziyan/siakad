@extends('layout.master')
@section('title', 'Siakad | Rapot Siswa')
@section('content')
<x-page-header judul="Detail Rapot Siswa" icon="icon-[lucide--file-text]" :breadcrumb="['Wali kelas', 'Rapot Siswa', 'Detail']">
    <a href="{{ route('wali.index_rapot') }}" class="btn btn-ghost">
        <span class="icon-[lucide--arrow-left] size-4"></span> Kembali
    </a>
    <a href="{{ $semester_sekarang ? route('wali.cetak', $siswa->id_siswa) : route('wali.cetak', ['siswa' => $siswa->id_siswa, 'kuri' => $id_kuri]) }}" class="btn btn-outline border-base-300 cetak">
        <span class="icon-[lucide--printer] size-4"></span> Cetak
    </a>
</x-page-header>
@if( $jadwal->count() == 0 )
<div role="alert" class="alert alert-error alert-soft mb-6">
    <span class="icon-[lucide--circle-alert] size-5"></span>
    <span>Jadwal input rapot belum ditentukan oleh admin.</span>
</div>
@endif
@include('rapot._pilih_semester', ['rute' => 'wali.detail_rapot'])
@if ($rapot_terkunci && $semester_sekarang)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--lock] size-5"></span>
    <span>Rapot ini sudah dikunci, jadi hanya bisa dilihat dan dicetak.</span>
</div>
@elseif (! $semester_sekarang)
<div role="alert" class="alert alert-info alert-soft mb-6">
    <span class="icon-[lucide--info] size-5"></span>
    <span>Rapot semester lalu hanya bisa dilihat dan dicetak.</span>
</div>
@endif
@php($boleh_ubah = $semester_sekarang && ! $rapot_terkunci)
@include('rapot._identitas', ['hidden' => true])
<x-card judul="Nilai dan catatan">
    @include('rapot._tabel_nilai')
    @include('rapot._kokurikuler')
    @include('rapot._ekskul')
    @include('rapot._catatan', ['bisa_ubah' => $boleh_ubah, 'presensi_otomatis' => \App\Support\ModulSekolah::nyala('presensi')])
    @if ($boleh_ubah)
    <div class="mt-6 flex justify-end border-t border-base-300 pt-6">
        @if ($jadwal->count() != 0)
        <button type="button" class="btn btn-primary simpan_ket">
            <span class="icon-[lucide--save] size-4"></span> Simpan
        </button>
        @else
        <button type="button" class="btn" disabled>Simpan</button>
        @endif
    </div>
    @endif
</x-card>
@endsection
@section('script')
@if ($semester_sekarang && ! $rapot_terkunci)
<script type="module">
    $('.simpan_ket').click(function () {
        var id_siswa = $('input[name="id_siswa"]').val();
        var id_kelas = $('input[name="id_kelas"]').val();
        var id_kuri = $('input[name="id_kuri"]').val();
        var keterangan = $('textarea[name="keterangan"]').val();
        var sakit = $('input[name="sakit"]').val();
        var izin = $('input[name="izin"]').val();
        var alpa = $('input[name="alpa"]').val();
        $.ajax({
            url: '{{ route('wali.set_catatan') }}',
            method: 'post',
            data: {
                id_siswa: id_siswa,
                id_kelas: id_kelas,
                id_kuri: id_kuri,
                keterangan: keterangan,
                sakit: sakit,
                izin: izin,
                alpa: alpa,
                '_token': "{{ csrf_token() }}",
            },
            success: function (data) {
                Swal.fire({
                    title: 'Berhasil',
                    icon: 'success',
                    text: 'Raport Berhasil Disimpan',
                    timer: 1500,
                    showConfirmButton: false,
                })
            },
            error: function (jqXHR, textStatus, errorThrown) {
                Swal.fire({
                    title: 'Gagal',
                    icon: 'error',
                    text: 'Raport Gagal Disimpan',
                    timer: 1500,
                    showConfirmButton: false,
                })
            }
        });
    });

</script>
@endif
@endsection
