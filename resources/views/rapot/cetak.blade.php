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
        katalog mata pelajaran dan urut sesuai urutan rapor.
    --}}
    @php
        $kelompokRapor = \App\Models\MataPelajaran::KELOMPOK;
        $perKelompok = $nilai->groupBy(fn ($data) => $data->kelompok_mapel ?? 'umum');
    @endphp
    <p style="font-weight: bold; margin-bottom: 4px;">A. INTRAKURIKULER</p>
    <table border="1" width="100%" cellspacing="0" cellpadding="4">
        <thead>
            <tr style="background-color: #E5E7EB;">
                <td class="tengah tebal" width="30px">NO</td>
                <td class="tengah tebal" width="170px">MATA PELAJARAN</td>
                <td class="tengah tebal" width="60px">NILAI AKHIR</td>
                <td class="tengah tebal">CAPAIAN KOMPETENSI</td>
            </tr>
        </thead>
        <tbody>
            @if ($nilai->isEmpty())
            <tr>
                <td colspan="4" class="tengah">Belum ada nilai untuk semester ini.</td>
            </tr>
            @endif
            @foreach ($perKelompok as $kelompok => $barisKelompok)
            @if ($perKelompok->count() > 1)
            <tr style="background-color: #F3F4F6;">
                <td colspan="4" class="tebal">{{ $kelompokRapor[$kelompok] ?? $kelompok }}</td>
            </tr>
            @endif
            @foreach ($barisKelompok as $data)
            <tr>
                <td class="tengah">{{ $no++ }}</td>
                <td>{{ $data->nama_mapel }}</td>
                <td class="tengah">{{ $data->nilai ?? '-' }}</td>
                <td class="kecil">{{ $data->deskripsi_capaian }}</td>
            </tr>
            @endforeach
            @endforeach
        </tbody>
    </table>

    <p style="font-weight: bold; margin: 12px 0 4px;">B. KOKURIKULER</p>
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

    <p style="font-weight: bold; margin: 12px 0 4px;">C. EKSTRAKURIKULER</p>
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
    <br>
    <table>
        <tr>
            <td width="400px">
                <h4>KETIDAK HADIRAN</h4>
            </td>
            <td>
                <h4>CATATAN WALI KELAS</h4>
            </td>
        </tr>
        <tr>
            <td>
                <table style="border: 1px solid black;">
                    <tr>
                        <td class="tebal" width="150px">Sakit</td>
                        <td class="tebal" width="25px">:</td>
                        <td class="tebal tengah" width="25px">{{ $catatan?->sakit }}</td>
                    </tr>
                    <tr>
                        <td class="tebal">Izin</td>
                        <td class="tebal">:</td>
                        <td class="tebal tengah">{{ $catatan?->izin }}</td>
                    </tr>
                    <tr>
                        <td class="tebal">Tanpa Keterangan</td>
                        <td class="tebal">:</td>
                        <td class="tebal tengah">{{ $catatan?->alpa }}</td>
                    </tr>
                </table>
            </td>
            <td>
                <table style="border: 1px solid black;">
                    <tr>
                        <td width="200px" height="40px">{{ $catatan?->keterangan }}</td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <br>
    <br>
    <br>
    <br>
    <br>
    <br>
    <table>
        <tr>
            <td width="300px"><b> Orang Tua/Wali Siswa, </b></td>
            <td width="200px"> <b> Wali Kelas, </b></td>
            <td><b> {{ $sekolahIni?->jabatanKepala() ?? 'Kepala Sekolah' }}, </b></td>
        </tr>
        <tr>
            <td height="70px"> </td>
            <td> </td>
            <td> </td>
        </tr>
        <tr>
            <td width="300px"><b> __________________ </b></td>
            <td width="200px"> <b style="text-transform: uppercase;"> <u> {{ $label['wali'] }}</u></b>
            </td>
            <td><b> <u>{{ $sekolahIni?->kepala_sekolah }}</u> </b></td>
        </tr>
        @if ($sekolahIni?->nip_kepala_sekolah)
        <tr>
            <td></td>
            <td></td>
            <td>NIP. {{ $sekolahIni->nip_kepala_sekolah }}</td>
        </tr>
        @endif
    </table>
</body>

</html>
