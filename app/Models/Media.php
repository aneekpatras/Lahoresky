<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An uploaded file (WordPress attachment). Files stay under /wp-content/uploads/ so URLs do not change. */
class Media extends Model
{
    protected $table = 'media';

    protected $guarded = [];

    protected $casts = ['sizes' => 'array', 'uploaded_at' => 'datetime'];

    public function url(): string
    {
        return $this->file === '' ? '' : url('/wp-content/uploads/'.$this->file);
    }

    /** _wp_attachment_metadata in the shape WordPress uses: ['file','width','height','sizes' => [name => size]]. */
    public function metadata(): array
    {
        if ($this->metadata_file === null) {
            return [];
        }
        $sizes = [];
        foreach ($this->sizes ?? [] as $s) {
            $sizes[$s['name']] = ['file' => $s['file'], 'width' => $s['width'], 'height' => $s['height'], 'mime-type' => $s['mime_type'] ?? ''];
        }

        return ['file' => $this->metadata_file, 'width' => (int) $this->width, 'height' => (int) $this->height, 'sizes' => $sizes];
    }
}
