<?php

namespace App\Support;

/**
 * Looks up library photos (config/photos.php + the built manifest) and
 * enforces "no photo twice on the same page" for the current request.
 */
class Photos
{
    /** @var array<string, true> */
    private array $claimed = [];

    private ?array $manifest = null;

    /**
     * @return array{name: string, src: string, srcset: string, width: int, height: int, alt: string, focus: string, stock: bool, group: string}|null
     */
    public function get(string $name): ?array
    {
        $config = config("photos.{$name}");
        $built = $this->manifest()[$name] ?? null;

        if (! $config || ! $built) {
            return null;
        }

        $srcset = collect($built['webp'])
            ->map(fn (string $path, int|string $width) => asset($path) . " {$width}w")
            ->implode(', ');

        return [
            'name' => $name,
            'src' => asset($config['file']),
            'srcset' => $srcset,
            'width' => (int) $built['width'],
            'height' => (int) $built['height'],
            'alt' => $config['alt'],
            'focus' => $config['focus'] ?? '50% 50%',
            'stock' => (bool) ($config['stock'] ?? false),
            'group' => $config['group'] ?? $name,
        ];
    }

    /**
     * True the first time a photo (or another photo made from the same
     * original) is used on this page, false after that.
     */
    public function claim(string $name): bool
    {
        $group = config("photos.{$name}.group", $name);

        if (isset($this->claimed[$group])) {
            return false;
        }

        return $this->claimed[$group] = true;
    }

    private function manifest(): array
    {
        if ($this->manifest === null) {
            $path = public_path('images/food/manifest.json');
            $this->manifest = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        }

        return $this->manifest;
    }
}
