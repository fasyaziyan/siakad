<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti tabungan {{ $t->nomor }}</title>
    <style>
        @page { margin: 24px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 16px; margin: 0; letter-spacing: 2px; }
        .kop { border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 10px; }
        .kop .nama { font-size: 14px; font-weight: bold; }
        .kecil { color: #444; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 3px 0; vertical-align: top; }
        .kanan { text-align: right; }
        .jumlah { font-size: 16px; font-weight: bold; }
        .terbilang { margin-top: 8px; padding: 6px; background: #f2f2f2; font-style: italic; }
        .batal { position: absolute; top: 120px; left: 120px; font-size: 56px; color: #c00; opacity: 0.35; transform: rotate(-20deg); font-weight: bold; letter-spacing: 4px; }
        .ttd td { padding-top: 6px; vertical-align: top; }
    </style>
</head>
<body>
    @if ($t->batal())
    <div class="batal">DIBATALKAN</div>
    @endif
    <div class="kop">
        <table>
            <tr>
                @if ($logo = \App\Support\TampilanSekolah::untuk($sekolah)->logoCetak())
                <td style="width: 56px"><img src="{{ $logo }}" alt="" style="max-width: 48px; max-height: 44px;"></td>
                @endif
                <td>
                    <div class="nama">{{ $sekolah?->nama }}</div>
                    @if ($sekolah?->alamat)<div class="kecil">{{ $sekolah->alamat }}</div>@endif
                    @if ($sekolah?->telepon)<div class="kecil">Telp. {{ $sekolah->telepon }}</div>@endif
                </td>
                <td class="kanan">
                    <h1>BUKTI {{ $t->setor() ? 'SETORAN' : 'PENARIKAN' }} TABUNGAN</h1>
                    <div>No. {{ $t->nomor }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info">
        <tr><td style="width: 130px">Nama siswa</td><td>: {{ $t->siswa?->nama }} (NISN {{ $t->siswa?->nisn }})</td></tr>
        <tr><td>Kelas</td><td>: {{ $t->siswa?->kelas?->tingkat?->nama_tingkat }} - {{ $t->siswa?->kelas?->nama_kelas }}</td></tr>
        <tr><td>Tanggal</td><td>: {{ \App\Models\PenerbitanRapor::tanggalIndonesia($t->tanggal) }}</td></tr>
        <tr><td>{{ $t->setor() ? 'Setoran' : 'Penarikan' }}</td><td class="jumlah">: {{ $t->rupiah() }}</td></tr>
        @unless ($t->batal())
        <tr><td>Saldo setelahnya</td><td>: {{ \App\Support\Rupiah::format($saldo) }}</td></tr>
        @endunless
        @if ($t->catatan)<tr><td>Catatan</td><td>: {{ $t->catatan }}</td></tr>@endif
    </table>
    <div class="terbilang">Terbilang: {{ ucfirst(\App\Support\Rupiah::terbilang($t->jumlah)) }}</div>

    @if ($t->batal())
    <p style="color: #c00">Transaksi ini dibatalkan pada {{ \App\Support\WaktuSekolah::tampil($t->dibatalkan_pada)?->format('d-m-Y H:i') }}@if ($t->dibatalkan_oleh) oleh {{ $t->dibatalkan_oleh }}@endif. Alasan: {{ $t->alasan_batal }}</p>
    @endif

    <table class="ttd" style="margin-top: 14px">
        <tr>
            <td class="kecil" style="width: 60%">Dicetak {{ \App\Support\WaktuSekolah::sekarang()->format('d-m-Y H:i') }}.</td>
            <td style="text-align: center">
                Petugas,<br><br><br><br>
                <strong>{{ $t->oleh ?: '........................' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
