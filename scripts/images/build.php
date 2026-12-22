<?php

/**
 * Builds web images from the JPEG originals in public/images/food/.
 *
 *   php scripts/images/build.php
 *
 * - Responsive WebP versions at 480 / 720 / original width. Never upscaled.
 * - The hero bowl cut-out: an antialiased mask (rim ellipse + base ellipse)
 *   saved as WebP with transparency, plus a PNG fallback.
 * - Originals are never modified.
 *
 * Writes public/images/food/manifest.json (sizes per image) for the views.
 */

const SRC = __DIR__ . '/../../public/images/food';
const OUT = __DIR__ . '/../../public/images/food/web';
const WIDTHS = [480, 720];
const QUALITY = 78;

$photos = [
    'prawn-curry-rice',
    'samosas-green-chilli',
    'grilled-ribs-board',
    'salmon-quinoa-bowl',
    'home-kitchen-cooking',
];

// Mask for the prawn curry bowl, tuned against the 900x609 original.
$bowl = [
    'source' => 'prawn-curry-rice',
    'rim' => ['cx' => 453, 'cy' => 355, 'rx' => 386, 'ry' => 197, 'angle' => 1],
    // Bottom edge of the bowl wall below the lip, measured column by column
    // against the shadow (x => y). Between these x values everything from the
    // rim centre down to this line is bowl.
    'wall' => [
        238 => 515, 258 => 547, 272 => 552,
        280 => 555, 300 => 563, 320 => 569, 340 => 574, 360 => 577, 380 => 582, 400 => 584,
        420 => 586, 440 => 589, 460 => 589, 480 => 589, 500 => 588, 520 => 587, 540 => 584,
        560 => 581, 580 => 577, 600 => 571, 620 => 565, 640 => 558, 660 => 549, 680 => 539,
        700 => 526, 708 => 521, 712 => 508,
    ],
    'inset' => 1.5,   // px pulled in from the edge so no table shows
    'samples' => 4,   // supersampling per axis for smooth edges
];

if (! is_dir(OUT)) {
    mkdir(OUT, 0775, true);
}

$manifest = [];

foreach ($photos as $name) {
    $src = imagecreatefromjpeg(SRC . "/{$name}.jpg");
    $w = imagesx($src);
    $h = imagesy($src);
    $entry = ['width' => $w, 'height' => $h, 'webp' => []];

    foreach (array_unique([...array_filter(WIDTHS, fn ($t) => $t < $w), $w]) as $target) {
        $file = "{$name}-{$target}.webp";
        $resized = resize($src, $target);
        imagewebp($resized, OUT . "/{$file}", QUALITY);
        $entry['webp'][$target] = "images/food/web/{$file}";
        imagedestroy($resized);
    }

    $manifest[$name] = $entry;
    imagedestroy($src);
    echo "{$name}: " . implode(', ', array_keys($entry['webp'])) . "\n";
}

// Hero cut-out.
$cut = cutout(SRC . "/{$bowl['source']}.jpg", $bowl);
$cw = imagesx($cut);
$ch = imagesy($cut);
$entry = ['width' => $cw, 'height' => $ch, 'webp' => [], 'png' => 'images/food/web/prawn-curry-cutout.png'];
foreach (array_unique([...array_filter(WIDTHS, fn ($t) => $t < $cw), $cw]) as $target) {
    $file = "prawn-curry-cutout-{$target}.webp";
    $resized = resize($cut, $target, true);
    imagewebp($resized, OUT . "/{$file}", 82);
    $entry['webp'][$target] = "images/food/web/{$file}";
    imagedestroy($resized);
}
imagepng($cut, OUT . '/prawn-curry-cutout.png', 9);
$manifest['prawn-curry-cutout'] = $entry;
echo "prawn-curry-cutout: {$cw}x{$ch}\n";

file_put_contents(SRC . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

// ---------------------------------------------------------------------------

function resize(\GdImage $img, int $width, bool $alpha = false): \GdImage
{
    $w = imagesx($img);
    $h = imagesy($img);
    $height = (int) round($h * $width / $w);
    $out = imagecreatetruecolor($width, $height);
    if ($alpha) {
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    }
    imagecopyresampled($out, $img, 0, 0, 0, 0, $width, $height, $w, $h);

    return $out;
}

function inside(array $e, float $x, float $y, float $inset): bool
{
    $a = deg2rad($e['angle']);
    $dx = $x - $e['cx'];
    $dy = $y - $e['cy'];
    $u = $dx * cos($a) + $dy * sin($a);
    $v = -$dx * sin($a) + $dy * cos($a);
    $rx = $e['rx'] - $inset;
    $ry = $e['ry'] - $inset;

    return ($u * $u) / ($rx * $rx) + ($v * $v) / ($ry * $ry) <= 1.0;
}

function inWall(array $m, float $x, float $y): bool
{
    $points = $m['wall'];
    $xs = array_keys($points);
    if ($x < $xs[0] || $x > end($xs) || $y < $m['rim']['cy']) {
        return false;
    }
    for ($i = 0; $i < count($xs) - 1; $i++) {
        [$x0, $x1] = [$xs[$i], $xs[$i + 1]];
        if ($x >= $x0 && $x <= $x1) {
            $t = ($x - $x0) / ($x1 - $x0);
            $bottom = $points[$x0] + $t * ($points[$x1] - $points[$x0]);

            return $y <= $bottom - $m['inset'];
        }
    }

    return false;
}

function cutout(string $path, array $m): \GdImage
{
    $src = imagecreatefromjpeg($path);
    $w = imagesx($src);
    $h = imagesy($src);

    // Bounding box of the shape plus a small margin, so the output is tightly cropped.
    $minX = (int) floor($m['rim']['cx'] - $m['rim']['rx']) - 6;
    $maxX = (int) ceil($m['rim']['cx'] + $m['rim']['rx']) + 6;
    $minY = (int) floor($m['rim']['cy'] - $m['rim']['ry']) - 6;
    $maxY = (int) ceil(max($m['rim']['cy'] + $m['rim']['ry'], max($m['wall']))) + 6;
    $minX = max(0, $minX);
    $minY = max(0, $minY);
    $maxX = min($w - 1, $maxX);
    $maxY = min($h - 1, $maxY);

    $ow = $maxX - $minX + 1;
    $oh = $maxY - $minY + 1;
    $out = imagecreatetruecolor($ow, $oh);
    imagealphablending($out, false);
    imagesavealpha($out, true);

    $n = $m['samples'];
    for ($y = $minY; $y <= $maxY; $y++) {
        for ($x = $minX; $x <= $maxX; $x++) {
            $rgb = imagecolorat($src, $x, $y);

            $hits = 0;
            for ($sy = 0; $sy < $n; $sy++) {
                for ($sx = 0; $sx < $n; $sx++) {
                    $px = $x + ($sx + 0.5) / $n;
                    $py = $y + ($sy + 0.5) / $n;
                    if (inside($m['rim'], $px, $py, $m['inset']) || inWall($m, $px, $py)) {
                        $hits++;
                    }
                }
            }
            $coverage = $hits / ($n * $n);
            $alpha = (int) round(127 * (1 - $coverage)); // GD: 0 opaque, 127 transparent
            imagesetpixel($out, $x - $minX, $y - $minY, imagecolorallocatealpha(
                $out, ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF, $alpha
            ));
        }
    }
    imagedestroy($src);

    return $out;
}
