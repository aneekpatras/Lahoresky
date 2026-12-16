<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The visitor's confirmation, same subject and text as live. */
class LeadThankYou extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Thank you for your interest');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.lead-thank-you');
    }
}
