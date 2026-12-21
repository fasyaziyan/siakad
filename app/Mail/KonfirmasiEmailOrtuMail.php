<?php

namespace App\Mail;

use App\Models\Sekolah;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tautan konfirmasi email orang tua sebelum notifikasi dikirim ke email itu. */
class KonfirmasiEmailOrtuMail extends Mailable
{
    public function __construct(public readonly string $tautanKonfirmasi, public readonly Sekolah $sekolah)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Konfirmasi email notifikasi - '.$this->sekolah->nama);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notifikasi',
            text: 'emails.notifikasi-teks',
            with: [
                'judul' => 'Konfirmasi email Anda',
                'isi' => 'Email ini dimasukkan di akun orang tua siakad '.$this->sekolah->nama.' untuk menerima notifikasi rapor, kehadiran dan tagihan anak. Tekan tombol di bawah dalam 3 hari untuk mengonfirmasinya. Kalau Anda tidak merasa memasukkan email ini, abaikan pesan ini.',
                'namaSekolah' => $this->sekolah->nama,
                'tautan' => $this->tautanKonfirmasi,
                'tombol' => 'Konfirmasi email',
                'pengaturan' => null,
            ],
        );
    }
}
