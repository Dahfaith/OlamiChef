{{--
    Image with an arched top (or square/circle). Lazy-loaded unless eager.

    Library photo (WebP srcset + JPEG fallback, alt from config/photos.php):
        <x-ui.arch-image photo="samosas-green-chilli" />
    Uploaded image (e.g. a chef photo from admin):
        <x-ui.arch-image :src="$chef->photo_url" :alt="$chef->name" />

    Falls back to a labelled placeholder when there is no image, or when the
    photo has already been used on this page (no photo repeats on a page).
    shape="none" ratio="natural" shows the whole image uncropped (the hero dish).
    Library photos are never shown larger than their original size: the box
    is capped at the photo's own width and height and cropped with
    object-fit: cover around the photo's focus point.
--}}
@props([
    'photo' => null,
    'src' => null,
    'alt' => null,
    'shape' => 'arch',
    'ratio' => '4/5',
    'width' => 800,
    'height' => 1000,
    'sizes' => '(min-width: 1024px) 40vw, 90vw',
    'placeholder' => 'Photo to come',
    'eager' => false,
])
@php
    $shapeClass = [
        'arch' => 'rounded-arch',
        'arch-sm' => 'rounded-arch-sm',
        'circle' => 'rounded-full',
        'square' => '',
        'none' => '',
    ][$shape] ?? 'rounded-arch';
    $ratioClass = [
        '4/5' => 'aspect-[4/5]',
        '3/4' => 'aspect-[3/4]',
        '1/1' => 'aspect-square',
        '3/2' => 'aspect-[3/2]',
        '2/3' => 'aspect-[2/3]',
        '4/3' => 'aspect-[4/3]',
        'natural' => '',
    ][$ratio] ?? 'aspect-[4/5]';

    $photos = app(\App\Support\Photos::class);
    $item = $photo ? $photos->get($photo) : null;

    if ($item && ! $photos->claim($item['name'])) {
        $placeholder = 'Photo already used on this page: ' . $item['name'];
        $item = null;
    }

    // Cropping a wide photo into a taller box needs a wider source than the
    // box itself (object-fit: cover fills the height). Scale the `sizes` hint
    // by that factor so the browser fetches a large enough file.
    if ($item && str_contains((string) $ratio, '/')) {
        [$rw, $rh] = array_map('floatval', explode('/', $ratio));
        $factor = ($item['width'] / $item['height']) / ($rw / $rh);
        if ($factor > 1.01) {
            $sizes = collect(explode(',', $sizes))
                ->map(fn ($part) => preg_replace('/(\S+)\s*$/', 'calc($1 * ' . round($factor, 3) . ')', trim($part)))
                ->implode(', ');
        }
    }

    // Shape and crop live on the image; caller classes (width, alignment) go on
    // the wrapper, so the inline 'never larger than the original' cap on the
    // image cannot clash with them.
    $imageClass = trim("block w-full {$shapeClass} {$ratioClass}");
    // Placeholders keep their own flex centring, so no `block` on them.
    $boxClass = trim("w-full {$shapeClass} {$ratioClass} " . $attributes->get('class'));
@endphp

@if ($item)
    <picture {{ $attributes->only('class')->class('block') }}>
        <source type="image/webp" srcset="{{ $item['srcset'] }}" sizes="{{ $sizes }}">
        <img
            src="{{ $item['src'] }}"
            alt="{{ $alt ?? $item['alt'] }}"
            width="{{ $item['width'] }}"
            height="{{ $item['height'] }}"
            @if ($eager) fetchpriority="high" @else loading="lazy" @endif
            decoding="async"
            style="max-width: {{ $item['width'] }}px; max-height: {{ $item['height'] }}px; object-position: {{ $item['focus'] }};"
            {{ $attributes->except('class')->class(["{$imageClass} mx-auto h-auto object-cover"]) }}
        >
    </picture>
@elseif ($src)
    <img
        src="{{ $src }}"
        alt="{{ $alt ?? '' }}"
        width="{{ $width }}"
        height="{{ $height }}"
        sizes="{{ $sizes }}"
        @if ($eager) fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        {{ $attributes->except('class')->class(["{$boxClass} object-cover"]) }}
    >
@else
    <x-ui.placeholder :label="$placeholder" :class="$boxClass" />
@endif
