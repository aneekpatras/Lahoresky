<?php

namespace App\Support\Wp;

/** paginate_links() with WordPress defaults: end_size 1, mid_size 2, prev/next, type "plain" (joined by "\n"). */
class Paginate
{
    /** @param string $base page-1 URL with trailing slash, e.g. https://site/blogs/ */
    public static function links(int $current, int $total, string $base, array $queryArgs = []): string
    {
        if ($total < 2) {
            return '';
        }
        // paginate_links() carries the current query arguments (e.g. property filters) onto every link:
        // urlencode_deep() values, add_query_arg() (which drops "=" of empty values), esc_url() ("&" -> "&#038;")
        $pairs = [];
        foreach ($queryArgs as $k => $v) {
            if (is_scalar($v)) {
                $pairs[] = $v === '' ? $k : $k.'='.urlencode((string) $v);
            }
        }
        $query = $pairs ? '?'.str_replace('&amp;', '&#038;', e(implode('&', $pairs))) : '';
        $url = fn (int $n) => e($n === 1 ? $base : $base.'page/'.$n.'/').$query;
        $links = [];
        if ($current > 1) {
            $links[] = '<a class="prev page-numbers" href="'.$url($current - 1).'">&laquo; Previous</a>';
        }
        $dots = false;
        for ($n = 1; $n <= $total; $n++) {
            if ($n === $current) {
                $links[] = '<span aria-current="page" class="page-numbers current">'.$n.'</span>';
                $dots = true;
            } elseif ($n <= 1 || ($n >= $current - 2 && $n <= $current + 2) || $n > $total - 1) {
                $links[] = '<a class="page-numbers" href="'.$url($n).'">'.$n.'</a>';
                $dots = true;
            } elseif ($dots) {
                $links[] = '<span class="page-numbers dots">&hellip;</span>';
                $dots = false;
            }
        }
        if ($current < $total) {
            $links[] = '<a class="next page-numbers" href="'.$url($current + 1).'">Next &raquo;</a>';
        }

        return implode("\n", $links);
    }
}
