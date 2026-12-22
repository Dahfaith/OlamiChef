<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores an uploaded photo for the public site.
 *
 * The photo is redrawn from its pixels and saved as a new JPEG, so nothing
 * from the original file is kept: no EXIF, no GPS location, no camera
 * details. It is turned upright first (phones record rotation in EXIF),
 * scaled down to at most MAX pixels on the long side and compressed.
 */
class ImageUpload
{
    public const MAX = 2000;

    public const QUALITY = 82;

    /** Rules for the upload field. */
    public const RULES = ['file', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:min_width=400,min_height=300'];

    public static function available(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /** Returns the public URL. Throws if the photo can't be read. */
    public static function store(UploadedFile $file, string $folder): string
    {
        if (! self::available()) {
            throw new RuntimeException('Photo processing is not available on this server.');
        }

        $bytes = file_get_contents($file->getRealPath());
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw new RuntimeException('That file could not be read as a photo.');
        }

        $image = self::upright($image, $file->getRealPath());
        $image = self::scaled($image);

        // White behind transparent PNG/WebP areas, as JPEG has no transparency.
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imageinterlace($canvas, true);

        ob_start();
        imagejpeg($canvas, null, self::QUALITY);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);
        imagedestroy($canvas);

        $path = trim($folder, '/') . '/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return Storage::url($path);
    }

    /** Remove a stored photo by its public URL (only files under /storage/). */
    public static function delete(?string $url): void
    {
        $path = $url ? (string) parse_url($url, PHP_URL_PATH) : '';
        if (str_starts_with($path, '/storage/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete(substr($path, strlen('/storage/')));
        }
    }

    private static function upright(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $rotated = imagerotate($image, $angle, 0);
        imagedestroy($image);

        return $rotated;
    }

    private static function scaled(\GdImage $image): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX / max($w, $h));
        if ($scale >= 1) {
            return $image;
        }
        $scaled = imagescale($image, (int) round($w * $scale), (int) round($h * $scale), IMG_BICUBIC);
        imagedestroy($image);

        return $scaled;
    }
}
