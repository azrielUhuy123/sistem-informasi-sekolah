<?php

namespace App\Mail;

use App\Models\PindahanPendaftar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PindahanDaftarUlangTokenMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PindahanPendaftar $pendaftar,
        public string $tokenUrl
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tautan Konfirmasi Daftar Ulang Siswa Pindahan');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ppdb.daftar-ulang-token',
            with: [
                'pendaftar' => $this->pendaftar,
                'tokenUrl' => $this->tokenUrl,
            ]
        );
    }
}
