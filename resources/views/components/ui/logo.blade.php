{{--
    Wordmark in the new palette.
    <x-ui.logo /> on light backgrounds, <x-ui.logo on-dark /> on aubergine/ember.
--}}
@props([
    'onDark' => false,
])
@php
    $ink = $onDark ? '#FBF4F1' : '#2A1526';
    $seal = $onDark ? '#F0A63A' : '#B5371F';
    $sealInk = $onDark ? '#2A1526' : '#FFFFFF';
@endphp
<svg viewBox="0 0 228 48" role="img" aria-label="Olami Chef Collective" {{ $attributes->class('h-10 w-auto') }}>
    <path d="M24 2C11.85 2 2 11.85 2 24v22h44V24C46 11.85 36.15 2 24 2Z" fill="{{ $seal }}"/>
    <text x="24" y="35" text-anchor="middle" font-family="'Young Serif', Georgia, serif" font-size="24" fill="{{ $sealInk }}">O</text>
    <text x="60" y="27" font-family="'Young Serif', Georgia, serif" font-size="24" fill="{{ $ink }}">Olami</text>
    <text x="61" y="43" font-family="'Instrument Sans Variable', 'Instrument Sans', system-ui, sans-serif" font-size="10" font-weight="600" letter-spacing="2.6" fill="{{ $ink }}">CHEF COLLECTIVE</text>
</svg>
