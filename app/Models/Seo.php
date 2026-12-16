<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Per-URL title/description/canonical overrides. Null fields mean "WordPress default" (what live prints today). */
class Seo extends Model
{
    protected $table = 'seo';

    protected $guarded = [];

    protected $casts = ['aioseo' => 'array'];

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}
