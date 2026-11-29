<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PindahanDaftarUlangCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $studentName,
        public string $nis,
        public string $resetUrl
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akun Siswa Pindahan Berhasil Dibuat');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ppdb.daftar-ulang-credentials',
            with: [
                'studentName' => $this->studentName,
                'nis' => $this->nis,
                'resetUrl' => $this->resetUrl,
            ]
        );
    }
}
