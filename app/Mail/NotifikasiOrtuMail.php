<?php

namespace App\Mail;

use App\Models\Notifikasi;
use App\Models\Sekolah;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Satu notifikasi orang tua lewat email (modul notifikasi). */
class NotifikasiOrtuMail extends Mailable
{
    public function __construct(public readonly Notifikasi $notifikasi, public readonly Sekolah $sekolah)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->notifikasi->judul.' - '.$this->sekolah->nama);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notifikasi',
            text: 'emails.notifikasi-teks',
            with: [
                'judul' => $this->notifikasi->judul,
                'isi' => $this->notifikasi->isi,
                'namaSekolah' => $this->sekolah->nama,
                'tautan' => $this->sekolah->url($this->notifikasi->tautan ?: '/ortu'),
                'tombol' => 'Buka siakad',
                'pengaturan' => $this->sekolah->url('/ortu/notifikasi'),
            ],
        );
    }
}
