<?php

namespace App\Mail;

use App\Models\Pago;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReciboViaje extends Mailable
{
    public function __construct(public Pago $pago)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Recibo de tu viaje #' . $this->pago->viaje_id);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.recibo');
    }
}
