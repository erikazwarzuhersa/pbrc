<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Support\TicketQrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketReady extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public readonly Ticket $ticket)
    {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'E-tiket PBRC · '.$this->ticket->bib_number,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.ticket-ready',
            with: ['ticket' => $this->ticket],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $qrData = TicketQrCode::dataUri($this->ticket->qr_token, 190);
        $pdf = Pdf::loadView('account.ticket-pdf', ['ticket' => $this->ticket, 'qrData' => $qrData])->setPaper('a5', 'portrait')->output();

        return [Attachment::fromData(fn () => $pdf, 'PBRC-'.$this->ticket->bib_number.'.pdf')->withMime('application/pdf')];
    }
}
