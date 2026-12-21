<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tagihan {{ $tagihan->nomor }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #111; max-width: 720px; margin: 32px auto; padding: 0 16px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin: 24px 0; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #ddd; vertical-align: top; }
        .kanan { text-align: right; }
        .kecil { color: #555; font-size: 12px; }
        .status { display: inline-block; padding: 2px 10px; border: 1px solid #111; border-radius: 4px; font-weight: bold; }
        .baris { display: flex; justify-content: space-between; gap: 24px; }
        @media print { .tombol { display: none; } body { margin: 0 auto; } }
    </style>
</head>
<body>
    <p class="tombol"><button onclick="window.print()">Cetak atau simpan PDF</button></p>
    <div class="baris">
        <div>
            <h1>Tagihan</h1>
            <div>{{ $tagihan->nomor }}</div>
        </div>
        <div class="kanan">
            <strong>{{ $penagih['nama'] ?: 'Siakad' }}</strong>
            @if ($penagih['alamat'])<div class="kecil">{{ $penagih['alamat'] }}</div>@endif
            @if ($penagih['kontak'])<div class="kecil">{{ $penagih['kontak'] }}</div>@endif
        </div>
    </div>

    <div class="baris" style="margin-top: 24px">
        <div>
            <div class="kecil">Kepada</div>
            <strong>{{ $tagihan->nama_sekolah }}</strong>
        </div>
        <div class="kanan">
            <div class="kecil">Tanggal</div>
            <div>{{ \App\Support\WaktuSekolah::tampil($tagihan->created_at)?->format('d-m-Y') }}</div>
            @if ($tagihan->jatuh_tempo)
            <div class="kecil" style="margin-top: 8px">Jatuh tempo</div>
            <div>{{ $tagihan->jatuh_tempo->format('d-m-Y') }}</div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Keterangan</th><th>Periode</th><th class="kanan">Jumlah</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $tagihan->keterangan }}</td>
                <td>@if ($tagihan->periode_mulai && $tagihan->periode_sampai){{ $tagihan->periode_mulai->format('d-m-Y') }} sampai {{ $tagihan->periode_sampai->format('d-m-Y') }}@else - @endif</td>
                <td class="kanan">{{ $tagihan->rupiah() }}</td>
            </tr>
            <tr>
                <th colspan="2" class="kanan">Total</th>
                <th class="kanan">{{ $tagihan->rupiah() }}</th>
            </tr>
        </tbody>
    </table>

    <p>Status: <span class="status">{{ $tagihan->namaStatus() }}</span>
        @if ($tagihan->dibayar_pada) pada {{ $tagihan->dibayar_pada->format('d-m-Y') }}@endif
    </p>

    @if ($tagihan->status === 'belum' && $penagih['rekening'])
    <p><strong>Pembayaran</strong><br><span style="white-space: pre-line">{{ $penagih['rekening'] }}</span></p>
    <p class="kecil">Sebutkan nomor tagihan {{ $tagihan->nomor }} saat membayar.</p>
    @endif
</body>
</html>
