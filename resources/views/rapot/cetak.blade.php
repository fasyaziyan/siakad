<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    {{-- <link rel="stylesheet" href="{{asset('bootstrap/bootstrap.min.css')}}"> --}}
    <title>Document</title>
    <style>
        p,
        td {
            font-family: "Times New Roman", Times, serif;
            font-size: 12px;
        }

        td.tengah {
            text-align: center;
        }

        td.tebal {
            font-weight: bold;
        }

        td.kecil {
            font-size: 11px;
        }

        th {
            font-weight: bold;
            font-size: 15px;
        }

        h4 {
            font-family: "Times New Roman", Times, serif;
            font-size: 15px;
            font-weight: bold;
        }

    </style>
</head>

<body>
    {{-- Kop rapor dari Pengaturan Sekolah. --}}
    <p align="center"><b>
            @if ($sekolahIni?->instansi_induk)
            {{ $sekolahIni->instansi_induk }}
            <br>
            @endif
            @if ($sekolahIni?->yayasan)
            {{ $sekolahIni->yayasan }}
            <br>
            @endif
            {{ mb_strtoupper((string) $sekolahIni?->nama) }}
            <br>
            <b>
    </p>
    @if ($sekolahIni?->alamat || $sekolahIni?->telepon)
    <p align="center"><b> {{ $sekolahIni->alamat }}{{ $sekolahIni->telepon ? ' Telp. '.$sekolahIni->telepon : '' }} <b></p>
    @endif
    <hr style="border: 1px solid #000;">
    <p align="center" style="font-weight: bold;">LAPORAN HASIL BELAJAR PESERTA DIDIK</p>
    <table>
        <tr>
            <th width="400px">
                <table>
                    <tr>
                        <td align="left">No Induk </td>
                        <td>:</td>
                        <td align="left">{{ $siswa->nisn }}</td>
                    </tr>
                    <tr>
                        <td align="left">Nama </td>
                        <td>:</td>
                        <td>{{ $siswa->nama }}</td>
                    </tr>
                    <tr>
                        <td align="left">Kelas </td>
                        <td>:</td>
                        <td align="left">{{ $label['tingkat'] }} -
                            {{ $label['kelas'] }}</td>
                    </tr>
                </table>
            </th>
            <th>
                <table>
                    <tr>
                        <td align="left">Semester </td>
                        <td>:</td>
                        <td align="left">{{ $label['semester'] }}</td>
                    </tr>
                    <tr>
                        <td align="left">Tahun Pelajaran </td>
                        <td>:</td>
                        <td>{{ $label['tahun_ajaran'] }}</td>
                    </tr>
                    <tr>
                        <td align="left"></td>
                        <td></td>
                        <td></td>
                    </tr>
                </table>
            </th>
        </tr>
    </table>

    {{--
        Intrakurikuler (format Kurikulum Merdeka): nilai akhir dan capaian
        kompetensi tiap mata pelajaran, dikelompokkan menurut kelompok di
        katalog mata pelajaran dan urut sesuai urutan rapor. Kolom kriteria
        dan predikat hanya kalau dinyalakan di Pengaturan Rapor. Bagian
        lain mengikuti komponen yang dipakai sekolah, dengan huruf urut.
    --}}
    @php
        $kelompokRapor = \App\Models\MataPelajaran::KELOMPOK;
        $perKelompok = $nilai->groupBy(fn ($data) => $data->kelompok_mapel ?? 'umum');
        $huruf = $rapor->hurufBagian();
        $kolomKriteria = $rapor->kolom('kriteria');
        $kolomPredikat = $rapor->kolom('predikat');
        $jumlahKolom = 4 + (int) $kolomKriteria + (int) $kolomPredikat;
    @endphp
    <p style="font-weight: bold; margin-bottom: 4px;">A. INTRAKURIKULER</p>
    <table border="1" width="100%" cellspacing="0" cellpadding="4">
        <thead>
            <tr style="background-color: #E5E7EB;">
                <td class="tengah tebal" width="30px">NO</td>
                <td class="tengah tebal" width="170px">MATA PELAJARAN</td>
                @if ($kolomKriteria)
                <td class="tengah tebal" width="55px">KRITERIA</td>
                @endif
                <td class="tengah tebal" width="60px">NILAI AKHIR</td>
                @if ($kolomPredikat)
                <td class="tengah tebal" width="60px">PREDIKAT</td>
                @endif
                <td class="tengah tebal">CAPAIAN KOMPETENSI</td>
            </tr>
        </thead>
        <tbody>
            @if ($nilai->isEmpty())
            <tr>
                <td colspan="{{ $jumlahKolom }}" class="tengah">Belum ada nilai untuk semester ini.</td>
            </tr>
            @endif
            @foreach ($perKelompok as $kelompok => $barisKelompok)
            @if ($perKelompok->count() > 1)
            <tr style="background-color: #F3F4F6;">
                <td colspan="{{ $jumlahKolom }}" class="tebal">{{ $kelompokRapor[$kelompok] ?? $kelompok }}</td>
            </tr>
            @endif
            @foreach ($barisKelompok as $data)
            <tr>
                <td class="tengah">{{ $no++ }}</td>
                <td>{{ $data->nama_mapel }}</td>
                @if ($kolomKriteria)
                <td class="tengah">{{ $data->kriteria }}</td>
                @endif
                <td class="tengah">{{ $data->nilai ?? '-' }}</td>
                @if ($kolomPredikat)
                <td class="tengah">{{ $data->predikat ?? '-' }}</td>
                @endif
                <td class="kecil">{{ $data->deskripsi_capaian }}</td>
            </tr>
            @endforeach
            @endforeach
        </tbody>
    </table>

    @isset($huruf['kokurikuler'])
    <p style="font-weight: bold; margin: 12px 0 4px;">{{ $huruf['kokurikuler'] }}. KOKURIKULER</p>
    <table border="1" width="100%" cellspacing="0" cellpadding="4">
        <tbody>
            @forelse ($kokurikuler as $k)
            <tr>
                <td class="kecil"><b>{{ $k->nama }}</b><br>{{ $k->deskripsi }}</td>
            </tr>
            @empty
            <tr>
                <td class="kecil">-</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @endisset

    @isset($huruf['ekskul'])
    <p style="font-weight: bold; margin: 12px 0 4px;">{{ $huruf['ekskul'] }}. EKSTRAKURIKULER</p>
    <table border="1" width="100%" cellspacing="0" cellpadding="4">
        <thead>
            <tr style="background-color: #E5E7EB;">
                <td class="tengah tebal" width="30px">NO</td>
                <td class="tengah tebal" width="170px">KEGIATAN EKSTRAKURIKULER</td>
                <td class="tengah tebal" width="80px">PREDIKAT</td>
                <td class="tengah tebal">KETERANGAN</td>
            </tr>
        </thead>
        <tbody>
            @forelse ($ekskul as $e)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $e->nama }}</td>
                <td class="tengah">{{ $e->predikat ?? '-' }}</td>
                <td class="kecil">{{ $e->keterangan }}</td>
            </tr>
            @empty
            <tr>
                <td class="tengah">1</td>
                <td>-</td>
                <td class="tengah">-</td>
                <td></td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @endisset

    @isset($huruf['presensi'])
    <p style="font-weight: bold; margin: 12px 0 4px;">{{ $huruf['presensi'] }}. KETIDAKHADIRAN</p>
    <table border="1" cellspacing="0" cellpadding="4" width="300px">
        @foreach (['sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Tanpa Keterangan'] as $kolom => $judul)
        <tr>
            <td width="200px">{{ $judul }}</td>
            <td class="tengah">{{ $catatan?->{$kolom} ?? 0 }} hari</td>
        </tr>
        @endforeach
    </table>
    @endisset

    @isset($huruf['catatan_wali'])
    <p style="font-weight: bold; margin: 12px 0 4px;">{{ $huruf['catatan_wali'] }}. CATATAN WALI KELAS</p>
    <table border="1" width="100%" cellspacing="0" cellpadding="6">
        <tr>
            <td height="40px">{{ $catatan?->keterangan }}</td>
        </tr>
    </table>
    @endisset

    {{-- Tanda tangan: tempat dan tanggal rapor di atas kolom kepala sekolah. --}}
    <br>
    <br>
    <table width="100%">
        @if ($rapor->tempat())
        <tr>
            @if ($rapor->pakai('ttd_ortu'))
            <td></td>
            @endif
            <td></td>
            <td>{{ $rapor->tempat() }}, {{ $tanggal_rapor ?? '....................' }}</td>
        </tr>
        @endif
        <tr>
            @if ($rapor->pakai('ttd_ortu'))
            <td width="34%"><b> Orang Tua/Wali Siswa, </b></td>
            @endif
            <td width="33%"> <b> Wali Kelas, </b></td>
            <td><b> {{ $sekolahIni?->jabatanKepala() ?? 'Kepala Sekolah' }}, </b></td>
        </tr>
        <tr>
            @if ($rapor->pakai('ttd_ortu'))
            <td height="70px"> </td>
            @endif
            <td height="70px"> </td>
            <td> </td>
        </tr>
        <tr>
            @if ($rapor->pakai('ttd_ortu'))
            <td><b> __________________ </b></td>
            @endif
            <td> <b style="text-transform: uppercase;"> <u> {{ $label['wali'] }}</u></b>
            </td>
            <td><b> <u>{{ $sekolahIni?->kepala_sekolah }}</u> </b></td>
        </tr>
        @if ($sekolahIni?->nip_kepala_sekolah)
        <tr>
            @if ($rapor->pakai('ttd_ortu'))
            <td></td>
            @endif
            <td></td>
            <td>NIP. {{ $sekolahIni->nip_kepala_sekolah }}</td>
        </tr>
        @endif
    </table>
</body>

</html>
