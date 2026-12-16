<?php

namespace App\Models;

use App\Models\Concerns\WpPostShape;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Post extends Model
{
    use WpPostShape;

    protected $guarded = [];

    protected $casts = ['oembed_cache' => 'array', 'old_slugs' => 'array', 'published_at' => 'datetime', 'modified_at' => 'datetime'];

    public function wpPostType(): string
    {
        return 'post';
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function categories(): MorphToMany
    {
        return $this->morphToMany(Category::class, 'categorizable')->orderBy('name');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('name');
    }
}
