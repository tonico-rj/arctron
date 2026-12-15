<?php

namespace App\Mail;

use App\Models\Compra;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CompraConfirmada extends Mailable
{
    public function __construct(public Compra $compra) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Compra {$this->compra->codigo_referencia} confirmada",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.compra-confirmada');
    }
}
