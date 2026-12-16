<?php

namespace App\Models;

use App\Models\Concerns\WpPostShape;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use WpPostShape;

    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime', 'modified_at' => 'datetime'];

    public function wpPostType(): string
    {
        return 'page';
    }

    /** _wp_page_template as the theme reads it ('' means the default page.php). */
    public function templateFile(): string
    {
        return $this->template === '' ? 'default' : $this->template;
    }
}
