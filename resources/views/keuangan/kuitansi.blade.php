<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $p->nomor }}</title>
    <style>
        @page { margin: 24px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 18px; margin: 0; letter-spacing: 2px; }
        .kop { border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 10px; }
        .kop .nama { font-size: 14px; font-weight: bold; }
        .kecil { color: #444; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 2px 0; vertical-align: top; }
        .rincian { margin-top: 10px; }
        .rincian th, .rincian td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
        .kanan { text-align: right !important; }
        .terbilang { margin-top: 8px; padding: 6px; background: #f2f2f2; font-style: italic; }
        .batal { position: absolute; top: 120px; left: 120px; font-size: 56px; color: #c00; opacity: 0.35; transform: rotate(-20deg); font-weight: bold; letter-spacing: 4px; }
        .ttd td { padding-top: 6px; vertical-align: top; }
    </style>
</head>
<body>
    @if ($p->batal())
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
                    <h1>KUITANSI</h1>
                    <div>No. {{ $p->nomor }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="info">
        <tr><td style="width: 120px">Telah terima dari</td><td>: {{ $p->siswa?->nama }} (NISN {{ $p->siswa?->nisn }})</td></tr>
        <tr><td>Kelas</td><td>: {{ $p->siswa?->kelas?->tingkat?->nama_tingkat }} - {{ $p->siswa?->kelas?->nama_kelas }}</td></tr>
        <tr><td>Tanggal bayar</td><td>: {{ \App\Models\PenerbitanRapor::tanggalIndonesia($p->tanggal) }}</td></tr>
        <tr><td>Cara bayar</td><td>: {{ $p->namaCara() }}</td></tr>
        @if ($p->catatan)<tr><td>Catatan</td><td>: {{ $p->catatan }}</td></tr>@endif
    </table>

    <table class="rincian">
        <thead>
            <tr><th style="width: 24px">No</th><th>Untuk pembayaran</th><th class="kanan" style="width: 120px">Jumlah</th></tr>
        </thead>
        <tbody>
            @foreach ($p->rincian as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $r->tagihan?->nama }}</td>
                <td class="kanan">{{ \App\Support\Rupiah::format($r->jumlah) }}</td>
            </tr>
            @endforeach
            <tr>
                <th colspan="2" class="kanan">Total</th>
                <th class="kanan">{{ $p->rupiah() }}</th>
            </tr>
        </tbody>
    </table>
    <div class="terbilang">Terbilang: {{ ucfirst(\App\Support\Rupiah::terbilang($p->total)) }}</div>

    @if ($p->batal())
    <p style="color: #c00">Pembayaran ini dibatalkan pada {{ \App\Support\WaktuSekolah::tampil($p->dibatalkan_pada)?->format('d-m-Y H:i') }}@if ($p->dibatalkan_oleh) oleh {{ $p->dibatalkan_oleh }}@endif. Alasan: {{ $p->alasan_batal }}</p>
    @endif

    <table class="ttd" style="margin-top: 14px">
        <tr>
            <td class="kecil" style="width: 60%">Dicetak {{ \App\Support\WaktuSekolah::sekarang()->format('d-m-Y H:i') }}. Simpan kuitansi ini sebagai bukti pembayaran.</td>
            <td style="text-align: center">
                Penerima,<br><br><br><br>
                <strong>{{ $p->oleh ?: '........................' }}</strong>
            </td>
        </tr>
    </table>
</body>
</html>
