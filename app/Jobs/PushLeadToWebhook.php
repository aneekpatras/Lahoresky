<?php

namespace App\Jobs;

use App\Models\Lead;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/**
 * Sends the lead to the CRM webhook with the same JSON body live sent (so the receiving side needs no change).
 * Contact-type forms use LEADS_WEBHOOK_URL, the property inquiry uses LEADS_PROPERTY_WEBHOOK_URL.
 * Disabled (LEADS_WEBHOOK_ENABLED not true, the default) or an empty URL marks the lead "skipped" without any call.
 * Non-200 answers are retried with backoff, then marked "failed".
 */
class PushLeadToWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public Lead $lead) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        if ($this->lead->webhook_status === 'sent') {
            return;
        }
        $url = (string) config($this->lead->isPropertyInquiry() ? 'site.leads.property_webhook_url' : 'site.leads.webhook_url');
        if (config('site.leads.webhook_enabled') !== true || $url === '') {
            $this->lead->forceFill(['webhook_status' => 'skipped'])->save();

            return;
        }

        $this->lead->increment('webhook_attempts');
        $response = Http::timeout(15)->asJson()->post($url, $this->payload());
        $this->lead->forceFill(['webhook_response_code' => $response->status()])->save();

        if ($response->status() !== 200) { // live accepted exactly 200
            throw new \RuntimeException('Lead webhook answered '.$response->status()); // retried with backoff
        }
        $this->lead->forceFill(['webhook_status' => 'sent', 'webhook_sent_at' => now()])->save();
    }

    public function failed(?\Throwable $e): void
    {
        $this->lead->forceFill(['webhook_status' => 'failed'])->save();
    }

    /** The exact keys and order of live's send_data_to_webhook() / send_property_data_to_webhook(). */
    public function payload(): array
    {
        $l = $this->lead;
        $website = rtrim(config('app.url'), '/');

        return $l->isPropertyInquiry()
            ? ['name' => $l->name, 'email' => $l->email, 'phone' => (string) $l->phone, 'bedrooms' => (string) $l->bedrooms,
                'project' => (string) $l->project, 'budget' => (string) $l->budget, 'calltime' => (string) $l->call_time,
                'website' => $website, 'ip_address' => (string) $l->ip]
            : ['name' => $l->name, 'email' => $l->email, 'phone' => (string) $l->phone, 'website' => $website,
                'message' => (string) $l->message, 'ip_address' => (string) $l->ip];
    }
}
