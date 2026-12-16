<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A form submission (contact, register interest, schedule a visit, property inquiry). */
class Lead extends Model
{
    public const FORMS = ['contact', 'register_interest', 'schedule_visit', 'property_inquiry'];

    protected $guarded = [];

    protected $casts = [
        'utm' => 'array', 'visit_date' => 'date', 'recaptcha_passed' => 'boolean',
        'notified_at' => 'datetime', 'confirmed_at' => 'datetime', 'webhook_sent_at' => 'datetime',
    ];

    public function isPropertyInquiry(): bool
    {
        return $this->form === 'property_inquiry';
    }
}
