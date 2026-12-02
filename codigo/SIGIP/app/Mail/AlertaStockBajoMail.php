<?php

namespace App\Mail;

use App\Models\Producto;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlertaStockBajoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Producto $producto
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Alerta de stock bajo - '.$this->producto->nombre,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin.stock-bajo',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}