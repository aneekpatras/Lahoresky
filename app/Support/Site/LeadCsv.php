<?php

namespace App\Support\Site;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;

/**
 * CSV of leads for the sales team: the contact and form fields only (no IP address, browser or reCAPTCHA data).
 * Cells that a spreadsheet would run as a formula (=, +, -, @, tab, CR) get a leading apostrophe.
 */
class LeadCsv
{
    public const COLUMNS = ['id' => 'ID', 'created_at' => 'Submitted (UTC)', 'form' => 'Form', 'name' => 'Name', 'email' => 'Email',
        'phone' => 'Phone', 'city' => 'City', 'project' => 'Project', 'bedrooms' => 'Bedrooms', 'budget' => 'Budget',
        'call_time' => 'Call time', 'visit_date' => 'Visit date', 'message' => 'Message', 'page_url' => 'Page', 'utm' => 'UTM',
        'webhook_status' => 'Webhook'];

    /** @param resource $out */
    public static function write(Builder $query, $out): void
    {
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads names correctly
        fputcsv($out, array_values(self::COLUMNS), escape: '');
        foreach ($query->lazy(500) as $lead) { // keeps the table's filters and sort order
            fputcsv($out, array_map([self::class, 'safe'], self::row($lead)), escape: '');
        }
    }

    /** @return list<string> */
    public static function row(Lead $lead): array
    {
        $row = [];
        foreach (array_keys(self::COLUMNS) as $key) {
            $value = $lead->{$key};
            $row[] = match ($key) {
                'created_at' => $value?->format('Y-m-d H:i:s') ?? '',
                'visit_date' => $value?->format('Y-m-d') ?? '',
                'form' => LeadResource::formLabel($value),
                'utm' => is_array($value) ? collect($value)->map(fn ($v, $k) => $k.'='.(is_scalar($v) ? $v : json_encode($v)))->implode('&') : (string) $value,
                default => (string) $value,
            };
        }

        return $row;
    }

    public static function safe(string $cell): string
    {
        return $cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$cell : $cell;
    }
}
