<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $judul }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:12px;padding:28px;">
<tr><td>
<p style="margin:0 0 16px;font-size:13px;color:#6b7280;">{{ $namaSekolah }}</p>
<h1 style="margin:0 0 12px;font-size:20px;line-height:1.3;">{{ $judul }}</h1>
<p style="margin:0 0 24px;font-size:15px;line-height:1.6;">{{ $isi }}</p>
<p style="margin:0 0 24px;"><a href="{{ $tautan }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:bold;">{{ $tombol }}</a></p>
@if ($pengaturan)
<p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.5;">Anda menerima email ini karena memakai akun orang tua di siakad {{ $namaSekolah }}. Atur atau matikan notifikasi email di <a href="{{ $pengaturan }}" style="color:#6b7280;">halaman notifikasi</a>.</p>
@endif
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
