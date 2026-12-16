<?php

namespace App\Models\Concerns;

/**
 * Pages, posts and properties are rendered by helpers ported from WordPress (excerpt, post_class, the_content)
 * that expect a WP_Post-like object. wp() gives that view of the row, with the original WordPress ID.
 */
trait WpPostShape
{
    abstract public function wpPostType(): string;

    public function wp(): object
    {
        return (object) [
            'ID' => (int) $this->wp_id,
            'post_type' => $this->wpPostType(),
            'post_name' => $this->slug,
            'post_title' => $this->title,
            'post_content' => $this->content,
            'post_excerpt' => $this->excerpt,
            'post_status' => $this->status,
            'comment_status' => $this->comment_status,
            'post_date' => $this->published_at?->format('Y-m-d H:i:s'),
        ];
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'publish');
    }

    /** WP_Query default order: post_date DESC (ID DESC breaks ties, as MySQL returned them). */
    public function scopeLatestFirst($query)
    {
        return $query->orderByDesc('published_at')->orderByDesc('wp_id');
    }
}
