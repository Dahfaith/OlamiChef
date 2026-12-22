<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        $label = Booking::STATUSES[$this->booking->status] ?? ucfirst($this->booking->status);
        return new Envelope(
            subject: "Olami Chef Collective — Booking Update ({$this->booking->reference_number}: {$label})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-status-updated',
        );
    }
}
