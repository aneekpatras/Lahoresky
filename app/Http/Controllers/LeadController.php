<?php

namespace App\Http\Controllers;

use App\Jobs\PushLeadToWebhook;
use App\Jobs\SendLeadNotifications;
use App\Models\Lead;
use App\Services\Recaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * POST /leads/submit: replaces admin-ajax.php's send_form_email / send_property_form_email.
 * Answers in the wp_send_json_success / _error shape the footer scripts already read:
 * {"success":true,"data":{"redirect":".../thank-you/"}} or {"success":false,"data":{"error":"..."}}.
 * The lead is saved before anything else; mail and webhook are queued separately.
 */
class LeadController extends Controller
{
    public function store(Request $request, Recaptcha $recaptcha): JsonResponse
    {
        $form = $request->input('action') === 'send_property_form_email'
            ? 'property_inquiry' : (in_array($request->input('form'), Lead::FORMS, true) ? $request->input('form') : 'contact');

        $v = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\-\s.]*$/'],
            'message' => ['nullable', 'string', 'max:5000'],
            'city' => ['nullable', 'string', 'max:100'],
            'visit_date' => ['nullable', 'date_format:Y-m-d'],
            'bedrooms' => ['nullable', 'string', 'max:100'],
            'project' => ['nullable', 'string', 'max:200'],
            'budget' => ['nullable', 'string', 'max:100'],
            'calltime' => ['nullable', 'string', 'max:100'],
            'page_url' => ['nullable', 'string', 'max:500'],
        ]);
        if ($v->fails()) {
            return $this->error($v->errors()->first(), 422, $v->errors()->toArray());
        }
        $d = $v->validated();

        // the register-interest popup shows a reCAPTCHA widget: check it on the server (live never did)
        $captcha = null;
        if ($form === 'register_interest' && $recaptcha->enabled()) {
            $captcha = $recaptcha->verify($request->input('g-recaptcha-response'), $request->ip());
            if (! $captcha) {
                return $this->error('Captcha Invalid! Please check the captcha!', 422);
            }
        }

        $pageUrl = $this->samePageUrl($d['page_url'] ?? null, $request->getHost()) ?? $this->samePageUrl($request->headers->get('referer'), $request->getHost());
        $lead = Lead::create([
            'form' => $form,
            'name' => trim(strip_tags($d['name'])),
            'email' => strtolower(trim($d['email'])),
            'phone' => isset($d['phone']) ? trim($d['phone']) : null,
            'message' => isset($d['message']) ? trim(strip_tags($d['message'])) : null,
            'city' => $this->clean($d['city'] ?? null),
            'visit_date' => $d['visit_date'] ?? null,
            'bedrooms' => $this->clean($d['bedrooms'] ?? null),
            'project' => $this->clean($d['project'] ?? null),
            'budget' => $this->clean($d['budget'] ?? null),
            'call_time' => $this->clean($d['calltime'] ?? null),
            'page_url' => $pageUrl,
            'utm' => $this->utm($pageUrl),
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'recaptcha_passed' => $captcha,
        ]);

        SendLeadNotifications::dispatch($lead);
        PushLeadToWebhook::dispatch($lead);

        return response()->json(['success' => true, 'data' => ['redirect' => wp_url('/thank-you/')]]);
    }

    private function error(string $message, int $status, array $errors = []): JsonResponse
    {
        return response()->json(['success' => false, 'data' => ['error' => $message] + ($errors ? ['errors' => $errors] : [])], $status);
    }

    private function clean(?string $v): ?string
    {
        $v = $v === null ? null : trim(strip_tags($v));

        return $v === '' ? null : $v;
    }

    /** Only URLs of this site are kept (the field is client-supplied). */
    private function samePageUrl(?string $url, string $host): ?string
    {
        if (! $url || parse_url($url, PHP_URL_HOST) !== $host) {
            return null;
        }

        return mb_substr($url, 0, 500);
    }

    private function utm(?string $url): ?array
    {
        parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $q);
        $utm = array_filter(array_intersect_key($q, array_flip(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'])), 'is_string');

        return $utm ? array_map(fn ($v) => mb_substr($v, 0, 200), $utm) : null;
    }
}
