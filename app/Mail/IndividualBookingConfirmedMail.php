<?php

namespace App\Mail;

use App\Models\IndividualBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IndividualBookingConfirmedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public IndividualBooking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '✓ Your Guide Booking is Confirmed — ' . ($this->booking->booking_number ?? '#' . $this->booking->id),
        );
    }

    public function content(): Content
    {
        $this->booking->loadMissing(['provider']);

        return new Content(
            view: 'emails.individual-booking-confirmed',
            with: [
                'booking'  => $this->booking,
                'provider' => $this->booking->provider,
            ]
        );
    }
}