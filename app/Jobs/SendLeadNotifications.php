<?php

namespace App\Jobs;

use App\Mail\LeadReceived;
use App\Mail\LeadThankYou;
use App\Models\Lead;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * The two mails live sent: the admin notification (to LEADS_NOTIFY_TO) and the visitor's thank-you.
 * Each one records when it went out, so a retry never sends a mail twice.
 */
class SendLeadNotifications implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public Lead $lead) {}

    /** @return list<int> seconds between retries */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        $to = config('site.leads.notify_to');
        if (! $this->lead->notified_at && $to) {
            Mail::to($to)->send(new LeadReceived($this->lead));
            $this->lead->forceFill(['notified_at' => now()])->save();
        }
        if (! $this->lead->confirmed_at) {
            Mail::to($this->lead->email)->send(new LeadThankYou($this->lead));
            $this->lead->forceFill(['confirmed_at' => now()])->save();
        }
    }
}
