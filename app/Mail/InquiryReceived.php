<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** Notification for the business owner. Photos are linked (expiring signed URLs), not attached. */
class InquiryReceived extends Mailable
{
    public function __construct(public Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        // Only server-controlled text in the subject (no user input => no header injection).
        return new Envelope(subject: 'Ново запитване за оглед на покрив №'.$this->inquiry->id);
    }

    public function content(): Content
    {
        $ttl = (int) config('inquiries.photos.link_ttl_hours');
        $links = $this->inquiry->photos->map(fn ($photo) => URL::temporarySignedRoute(
            'inquiries.photo', now()->addHours($ttl), ['photo' => $photo->id]
        ))->all();

        return new Content(
            view: 'emails.inquiry-received',
            text: 'emails.inquiry-received-text',
            with: ['inquiry' => $this->inquiry, 'photoLinks' => $links, 'ttl' => $ttl],
        );
    }
}
