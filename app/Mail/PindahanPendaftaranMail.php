<?php

namespace App\Mail;

use App\Models\PindahanPendaftar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PindahanPendaftaranMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $mailSubject;

    public function __construct(
        public PindahanPendaftar $pendaftar,
        public string $statusUrl
    ) {
        $this->mailSubject = match ($pendaftar->status) {
            'diterima' => 'Selamat! Pendaftaran Siswa Pindahan Anda Diterima',
            'ditolak' => 'Informasi Status Pendaftaran Siswa Pindahan',
            default => 'Konfirmasi Pendaftaran Siswa Pindahan',
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ppdb.pendaftaran',
            with: [
                'subject' => $this->mailSubject,
                'pendaftar' => $this->pendaftar,
                'statusUrl' => $this->statusUrl,
            ]
        );
    }
}
