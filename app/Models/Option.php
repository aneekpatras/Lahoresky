<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Site settings (a whitelist of the old wp_options; never secrets). */
class Option extends Model
{
    protected $guarded = [];

    protected $casts = ['value' => 'json'];
}
