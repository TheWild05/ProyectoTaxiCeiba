<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AvisoViaje extends Mailable
{
    public function __construct(public string $mensaje)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aviso de tu viaje');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aviso');
    }
}
