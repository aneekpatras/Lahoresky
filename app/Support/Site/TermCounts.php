<?php

namespace App\Support\Site;

use Illuminate\Support\Facades\DB;

/**
 * Recomputes categories.count / tags.count the way WordPress's _update_post_term_count() did (checked against all
 * imported terms): a category counts its published posts and published properties, a tag its published posts.
 * The count decides which categories are listed (sidebar, category list, sitemap).
 */
class TermCounts
{
    public static function refresh(): void
    {
        $cat = [];
        foreach ([['posts', 'post'], ['properties', 'property']] as [$table, $type]) {
            foreach (self::counts('categorizables', 'categorizable', 'category_id', $table, $type) as $id => $n) {
                $cat[$id] = ($cat[$id] ?? 0) + $n;
            }
        }
        self::write('categories', $cat);
        self::write('tags', self::counts('taggables', 'taggable', 'tag_id', 'posts', 'post'));
    }

    /** @return array<int, int> term id => published objects */
    private static function counts(string $pivot, string $morph, string $fk, string $table, string $type): array
    {
        return DB::table($pivot)
            ->join($table, $table.'.id', '=', $pivot.'.'.$morph.'_id')
            ->where($pivot.'.'.$morph.'_type', $type)
            ->where($table.'.status', 'publish')
            ->groupBy($pivot.'.'.$fk)
            ->selectRaw($pivot.'.'.$fk.' as term, count(*) as n')
            ->pluck('n', 'term')->map(fn ($n) => (int) $n)->all();
    }

    private static function write(string $table, array $counts): void
    {
        foreach (DB::table($table)->get(['id', 'count']) as $row) {
            $n = $counts[$row->id] ?? 0;
            if ((int) $row->count !== $n) {
                DB::table($table)->where('id', $row->id)->update(['count' => $n]);
            }
        }
    }
}
