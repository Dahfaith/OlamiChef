{{--
    Pill button. One primary per section.
    <x-ui.button href="/book">Plan an evening</x-ui.button>
    <x-ui.button variant="secondary" type="submit">Send</x-ui.button>
    Variants: primary (ember), secondary (outline), on-dark (saffron), ghost-on-dark.
--}}
@props([
    'href' => null,
    'variant' => 'primary',
    'size' => null,
    'type' => 'button',
])
@php
    $classes = [
        'primary' => 'btn-primary',
        'secondary' => 'btn-secondary',
        'on-dark' => 'btn-on-dark',
        'ghost-on-dark' => 'btn-ghost-on-dark',
    ][$variant] ?? 'btn-primary';

    if ($size === 'sm') {
        $classes .= ' btn-sm';
    }
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
