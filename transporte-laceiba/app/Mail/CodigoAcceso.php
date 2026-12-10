<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CodigoAcceso extends Mailable
{
    public function __construct(public string $nombre, public string $codigo)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu código de acceso');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.codigo');
    }
}
