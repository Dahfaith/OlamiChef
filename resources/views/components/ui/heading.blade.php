{{--
    Section heading: optional eyebrow, display title and intro.
    <x-ui.heading id="dishes-title" eyebrow="On the menu" size="lg">
        Signature dishes
        <x-slot:intro>Cooked from what each region does best.</x-slot:intro>
    </x-ui.heading>
    Sizes: xl (hero, ~130px desktop), lg (~88px), md (~64px), sm (~36px).
--}}
@props([
    'level' => 2,
    'size' => 'lg',
    'eyebrow' => null,
    'align' => 'left',
    'id' => null,
    'intro' => null,
])
@php
    $tag = 'h' . max(1, min(4, (int) $level));
    $sizeClass = [
        'xl' => 'text-display-xl',
        'lg' => 'text-display-lg',
        'md' => 'text-display-md',
        'sm' => 'text-display-sm',
    ][$size] ?? 'text-display-lg';
    $centered = $align === 'center';
@endphp
<div {{ $attributes->class(['max-w-4xl', 'mx-auto text-center' => $centered]) }}>
    @if ($eyebrow)
        <p class="eyebrow mb-4">{{ $eyebrow }}</p>
    @endif
    <{{ $tag }} @if ($id) id="{{ $id }}" @endif class="{{ $sizeClass }}">{{ $slot }}</{{ $tag }}>
    @if ($intro && trim($intro) !== '')
        <div @class(['mt-6 max-w-prose text-lead', 'mx-auto' => $centered])>{{ $intro }}</div>
    @endif
</div>
