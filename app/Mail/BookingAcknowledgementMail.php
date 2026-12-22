<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingAcknowledgementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Olami Chef Collective — Booking Enquiry Received ({$this->booking->reference_number})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-acknowledgement',
        );
    }
}
