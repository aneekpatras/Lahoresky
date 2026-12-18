<?php

namespace App\Support\Site;

use App\Models\Media;
use Illuminate\Support\Facades\DB;

/**
 * Where an uploaded file is used. A file in use is never deleted. The check is deliberately broad (a false "in use"
 * only blocks a delete): IDs in featured images, sliders and site options; the file path (any size) or the
 * WordPress image ID in content, Elementor data, property image URLs, menu links, the Blade views and static CSS.
 */
class MediaUsage
{
    /** @return list<string> human-readable places, empty when unused */
    public static function of(Media $media): array
    {
        $uses = [];
        $add = function (string $what, int $n) use (&$uses) {
            if ($n > 0) {
                $uses[] = $what.($n > 1 ? " ($n)" : '');
            }
        };
        $add('featured image of posts', DB::table('posts')->where('featured_media_id', $media->id)->count());
        $add('featured image of properties', DB::table('properties')->where('featured_media_id', $media->id)->count());
        $add('sliders', DB::table('sliders')->where('image_media_id', $media->id)->orWhere('image_mobile_media_id', $media->id)->count());
        foreach (['site_logo' => 'site logo', 'site_icon' => 'site icon'] as $key => $label) {
            $add($label, (int) ((int) json_decode((string) DB::table('options')->where('key', $key)->value('value')) === (int) $media->wp_id));
        }
        if ($media->file === '') {
            return $uses;
        }

        // the path without extension matches the original and every size (name-300x169.webp)
        $stem = preg_replace('/\.[A-Za-z0-9]+$/', '', $media->file);
        $needles = [$stem, str_replace('/', '\/', $stem)];
        $idNeedles = ['wp-image-'.$media->wp_id.'"', 'wp-image-'.$media->wp_id.' ', '"id":'.$media->wp_id.',', '"id":'.$media->wp_id.'}'];
        $like = function ($q, array $columns, array $values) {
            $q->where(function ($q) use ($columns, $values) {
                foreach ($columns as $c) {
                    foreach ($values as $v) {
                        $q->orWhere($c, 'like', '%'.addcslashes($v, '%_\\').'%');
                    }
                }
            });
        };
        foreach (['posts' => 'posts', 'pages' => 'pages', 'properties' => 'properties'] as $table => $label) {
            $columns = $table === 'pages' ? ['content', 'elementor_data'] : ($table === 'properties' ? ['content', 'logo_image_url', 'ads_image_url'] : ['content']);
            $add("$label content", DB::table($table)->where(fn ($q) => $like($q, $columns, array_merge($needles, $idNeedles)))->count());
        }
        $add('testimonials', DB::table('testimonials')->where(fn ($q) => $like($q, ['content'], $needles))->count());
        $add('menu links', DB::table('menu_items')->where(fn ($q) => $like($q, ['url'], $needles))->count());
        $add('site options', DB::table('options')->where(fn ($q) => $like($q, ['value'], $needles))->count());

        $files = 0;
        foreach (self::staticFiles() as $file) {
            $text = (string) @file_get_contents($file);
            if (str_contains($text, $stem) || str_contains($text, $needles[1])) {
                $files++;
            }
        }
        $add('page templates / stylesheets', $files);

        return $uses;
    }

    /** Blade views and the theme/Elementor stylesheets that may name upload files directly. */
    private static function staticFiles(): array
    {
        $files = [];
        foreach ([resource_path('views'), public_path('wp-content/themes'), public_path('wp-content/uploads/elementor/css')] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && preg_match('/\.(php|css|js|html)$/', $f->getFilename())) {
                    $files[] = $f->getPathname();
                }
            }
        }

        return $files;
    }
}
