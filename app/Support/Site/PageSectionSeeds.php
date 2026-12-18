<?php

namespace App\Support\Site;

use Illuminate\Support\Facades\DB;

/** The first fill of page_sections, generated from the views by tools/sections/convert.py. Never overwrites a row. */
class PageSectionSeeds
{
    public static function path(string $slug): string
    {
        return database_path('data/page-sections/'.$slug.'.json');
    }

    /** @return list<array{key: string, type: string, group_label: string, label: string, sort: int, value: string}> */
    public static function rows(string $slug): array
    {
        return json_decode(file_get_contents(self::path($slug)), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function insertMissing(array $slugs): int
    {
        $n = 0;
        foreach ($slugs as $slug) {
            $have = DB::table('page_sections')->where('page_slug', $slug)->pluck('key')->flip();
            foreach (self::rows($slug) as $row) {
                if ($have->has($row['key'])) {
                    continue;
                }
                DB::table('page_sections')->insert($row + ['page_slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
                $n++;
            }
        }
        if ($n > 0) {
            SiteCache::flush(); // rows inserted without the model: drop cached (possibly empty) section lists
        }

        return $n;
    }

    /** Copies the admin labels (block and field names) from the seed files; values and keys are never touched. */
    public static function syncLabels(array $slugs): int
    {
        $n = 0;
        foreach ($slugs as $slug) {
            foreach (self::rows($slug) as $row) {
                $n += DB::table('page_sections')->where('page_slug', $slug)->where('key', $row['key'])
                    ->where(fn ($q) => $q->where('label', '!=', $row['label'])->orWhere('group_label', '!=', $row['group_label']))
                    ->update(['label' => $row['label'], 'group_label' => $row['group_label']]);
            }
        }

        return $n;
    }
}
