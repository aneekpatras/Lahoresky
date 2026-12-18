<?php

namespace App\Support\Site;

use App\Models\Media;
use App\Models\Option;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores an uploaded image the way WordPress does (YYYY/MM folder, the registered image sizes, attachment metadata),
 * but safer: only JPEG/PNG/WebP/GIF (no SVG), checked by content not by name, re-encoded with GD (strips EXIF/GPS and
 * anything appended to the file), and a new file name ("{name}-{random}.{ext}") with the extension of the real type.
 */
class MediaUploader
{
    public const TYPES = [IMAGETYPE_JPEG => ['image/jpeg', 'jpg'], IMAGETYPE_PNG => ['image/png', 'png'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'], IMAGETYPE_GIF => ['image/gif', 'gif']];

    public static function root(): string
    {
        return rtrim(config('site.uploads.path'), '/\\');
    }

    /** @throws RuntimeException with a message for the admin when the file is refused */
    public static function store(string $path, string $originalName, string $alt = '', string $title = ''): Media
    {
        $size = @filesize($path);
        if (! $size || $size > config('site.uploads.max_kb') * 1024) {
            throw new RuntimeException('The file is empty or larger than '.round(config('site.uploads.max_kb') / 1024, 1).' MB.');
        }
        $info = @getimagesize($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! $info || ! isset(self::TYPES[$info[2]]) || self::TYPES[$info[2]][0] !== $mime) {
            throw new RuntimeException('Only JPEG, PNG, WebP and GIF images can be uploaded.');
        }
        [$w, $h] = $info;
        if ($w < 1 || $h < 1 || $w > config('site.uploads.max_side') || $h > config('site.uploads.max_side') || $w * $h > config('site.uploads.max_pixels')) {
            throw new RuntimeException('The image is too large (max. '.config('site.uploads.max_side').' px per side).');
        }
        [$mime, $ext] = self::TYPES[$info[2]];

        $previousLimit = ini_get('memory_limit');
        ini_set('memory_limit', '512M');
        try {
            $image = @imagecreatefromstring((string) file_get_contents($path));
            if (! $image) {
                throw new RuntimeException('The image could not be read.');
            }
            $dir = now()->format('Y/m');
            $base = Str::limit(Str::slug(str_replace('.', ' ', pathinfo($originalName, PATHINFO_FILENAME))), 60, '') ?: 'image';
            do {
                $name = $base.'-'.Str::lower(Str::random(6));
            } while (file_exists(self::root()."/$dir/$name.$ext"));
            if (! is_dir(self::root()."/$dir") && ! mkdir(self::root()."/$dir", 0755, true) && ! is_dir(self::root()."/$dir")) {
                throw new RuntimeException('The upload folder could not be created.');
            }

            self::save($image, self::root()."/$dir/$name.$ext", $info[2]);
            $sizes = [];
            foreach (self::registeredSizes() as [$sizeName, $maxW, $maxH, $crop]) {
                $dims = self::dimensions($w, $h, $maxW, $maxH, $crop);
                if ($dims === null) {
                    continue;
                }
                $file = "$name-{$dims[0]}x{$dims[1]}.$ext";
                self::save(self::resize($image, $w, $h, $dims, $crop), self::root()."/$dir/$file", $info[2]);
                $sizes[] = ['name' => $sizeName, 'file' => $file, 'width' => $dims[0], 'height' => $dims[1], 'mime_type' => $mime];
            }
            imagedestroy($image);
        } finally {
            ini_set('memory_limit', $previousLimit);
        }

        return Media::create([
            'wp_id' => WpIds::nextPostId(),
            'file' => "$dir/$name.$ext",
            'mime_type' => $mime,
            'width' => $w,
            'height' => $h,
            'metadata_file' => "$dir/$name.$ext",
            'sizes' => $sizes,
            'alt' => $alt,
            'title' => $title !== '' ? $title : pathinfo($originalName, PATHINFO_FILENAME), // WordPress: the file name
            'parent_wp_id' => 0,
            'uploaded_at' => now(),
        ]);
    }

    /** WordPress's sizes in the order its metadata lists them: [name, max width, max height, crop]. */
    public static function registeredSizes(): array
    {
        $o = fn (string $key, int $default): int => (int) (Option::where('key', $key)->value('value') ?? $default);

        return [
            ['medium', $o('medium_size_w', 300), $o('medium_size_h', 300), false],
            ['large', $o('large_size_w', 1024), $o('large_size_h', 1024), false],
            ['thumbnail', $o('thumbnail_size_w', 150), $o('thumbnail_size_h', 150), true],
            ['medium_large', $o('medium_large_size_w', 768), $o('medium_large_size_h', 0), false],
            ['1536x1536', 1536, 1536, false],
            ['2048x2048', 2048, 2048, false],
        ];
    }

    /** image_resize_dimensions(): null when no smaller copy is needed. A height/width of 0 means "any". */
    public static function dimensions(int $w, int $h, int $maxW, int $maxH, bool $crop): ?array
    {
        if ($crop) {
            if ($w <= $maxW && $h <= $maxH) {
                return null;
            }

            return [min($maxW, $w), min($maxH, $h)];
        }
        $ratios = [];
        if ($maxW > 0 && $w > $maxW) {
            $ratios[] = $maxW / $w;
        }
        if ($maxH > 0 && $h > $maxH) {
            $ratios[] = $maxH / $h;
        }
        if ($ratios === []) {
            return null;
        }
        $r = min($ratios);

        return [max(1, (int) round($w * $r)), max(1, (int) round($h * $r))];
    }

    private static function resize(\GdImage $src, int $w, int $h, array $dims, bool $crop): \GdImage
    {
        [$dw, $dh] = $dims;
        $dst = imagecreatetruecolor($dw, $dh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        if ($crop) { // centre crop, as WordPress does by default
            $scale = max($dw / $w, $dh / $h);
            $cw = (int) round($dw / $scale);
            $ch = (int) round($dh / $scale);
            imagecopyresampled($dst, $src, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) / 2), $dw, $dh, $cw, $ch);
        } else {
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $w, $h);
        }

        return $dst;
    }

    private static function save(\GdImage $image, string $file, int $type): void
    {
        imagesavealpha($image, true);
        $ok = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $file, 90),
            IMAGETYPE_PNG => imagepng($image, $file, 9),
            IMAGETYPE_WEBP => imagewebp($image, $file, 90),
            IMAGETYPE_GIF => imagegif($image, $file),
        };
        if (! $ok) {
            throw new RuntimeException('The image could not be saved.');
        }
        @chmod($file, 0644);
    }

    /** Deletes the file and its sizes (only inside the uploads folder). */
    public static function deleteFiles(Media $media): void
    {
        if ($media->file === '') {
            return;
        }
        $root = realpath(self::root());
        $dir = dirname($media->file);
        $files = array_merge([basename($media->file)], array_map(fn ($s) => basename((string) $s['file']), $media->sizes ?? []));
        foreach (array_unique($files) as $file) {
            $full = realpath(self::root().'/'.$dir.'/'.$file);
            if ($root && $full && str_starts_with($full, $root.DIRECTORY_SEPARATOR) && is_file($full)) {
                @unlink($full);
            }
        }
    }
}
