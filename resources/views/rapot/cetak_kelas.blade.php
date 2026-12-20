<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rapor satu kelas</title>
    @include('rapot._gaya_cetak')
    <style>
        .halaman-baru {
            page-break-before: always;
        }
    </style>
</head>

<body>
    {{-- Semua rapor satu kelas, tiap siswa mulai di halaman baru. --}}
    @foreach ($semua as $data)
    <div @class(['halaman-baru' => ! $loop->first])>
        @include('rapot._isi_cetak', $data + ['no' => 1])
    </div>
    @endforeach
</body>

</html>
