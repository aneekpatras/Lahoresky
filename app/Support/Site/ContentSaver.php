<?php

namespace App\Support\Site;

use App\Support\Wp\BlockEditor;
use Illuminate\Database\Eloquent\Model;

/**
 * What WordPress does when a post or property is saved in wp-admin, for the Filament forms:
 * block content <-> editor items, old slug kept for the 301 redirect, publish date, modified date,
 * then term counts and the page cache refreshed.
 */
class ContentSaver
{
    /** Form state for an existing record: the content split into editor items. */
    public static function fill(array $data): array
    {
        $data['blocks'] = BlockEditor::toItems($data['content'] ?? '');

        return $data;
    }

    /** Data to store, from the form state ($record = null when creating). */
    public static function prepare(array $data, ?Model $record): array
    {
        if (array_key_exists('blocks', $data)) {
            $data['content'] = BlockEditor::toContent($data['blocks']);
            unset($data['blocks']);
        }
        $data['excerpt'] = (string) ($data['excerpt'] ?? '');

        // WordPress sets post_date when a post is first published without a date
        if (($data['status'] ?? '') === 'publish' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $data['published_at'] ??= $record?->published_at ?? now();

        if ($record === null) {
            $data['wp_id'] = WpIds::nextPostId();
            $data['modified_at'] = now();

            return $data;
        }

        $data = self::rememberOldSlug($record, $data);

        // post_modified changes only on a real change, so saving an untouched form changes nothing (sitemap lastmod)
        $probe = (clone $record)->fill($data);
        if ($probe->isDirty()) {
            $data['modified_at'] = now();
        }

        return $data;
    }

    /** After the record and its categories/tags are saved. */
    public static function saved(): void
    {
        TermCounts::refresh();
        SiteCache::flush();
    }

    /** Keeps the previous slug of a published item as an old slug (301 redirect), like WordPress's _wp_old_slug. */
    public static function rememberOldSlug(Model $record, array $data): array
    {
        $old = (string) $record->slug;
        $new = (string) ($data['slug'] ?? $old);
        $original = $record->old_slugs;
        $list = array_values(array_filter((array) ($original ?? []), fn ($s) => $s !== $new));
        if ($old !== '' && $old !== $new && $record->status === 'publish' && ! in_array($old, $list, true)) {
            $list[] = $old;
        }
        // keep the stored value (null or a list) when nothing changed
        $data['old_slugs'] = $list === array_values((array) ($original ?? [])) ? $original : ($list ?: null);

        return $data;
    }
}
