<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-ticket reservasi. */
class ETicketMail extends Mailable
{
    public function __construct(public array $ticket)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('E-ticket Anda :code · Kingwood Hotel and Resort', ['code' => $this->ticket['rooms'][0]['code']]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.eticket', text: 'emails.eticket_text', with: ['t' => $this->ticket]);
    }
}
