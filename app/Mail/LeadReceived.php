<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Admin notification. Sent from the site's own address with Reply-To = visitor (live forged From = visitor). */
class LeadReceived extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New Form Submission from User',
            replyTo: [new Address($this->lead->email, $this->lead->name)]);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.lead-received');
    }
}
