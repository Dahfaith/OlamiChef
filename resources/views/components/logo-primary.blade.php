@props(['variant' => 'light', 'class' => 'w-56 h-auto'])
@php
    $primaryInk = $variant === 'dark' ? '#FFFFFF' : '#18181B';
    $subInk = $variant === 'dark' ? 'rgba(255,255,255,0.85)' : '#64748B';
    $accent = $variant === 'dark' ? '#FFFFFF' : '#F26422';
    $sealText = $variant === 'dark' ? '#F26422' : '#FFFFFF';
@endphp
<svg viewBox="0 0 340 120" class="{{ $class }}" aria-label="Olami Chef Collective Primary Logo" role="img">
    <g transform="translate(170, 30)">
        <circle cx="0" cy="0" r="22" fill="{{ $accent }}" />
        <text x="-6" y="5" text-anchor="middle" font-family="Georgia, serif" font-size="16" font-weight="600" fill="{{ $sealText }}">O</text>
        <text x="6" y="7" text-anchor="middle" font-family="Georgia, serif" font-size="15" font-weight="600" fill="{{ $sealText }}" font-style="italic">C</text>
    </g>
    <text x="170" y="80" text-anchor="middle" font-family="'Plus Jakarta Sans', sans-serif" font-size="28" font-weight="700" fill="{{ $primaryInk }}" letter-spacing="8">OLAMI</text>
    <text x="170" y="104" text-anchor="middle" font-family="'Plus Jakarta Sans', sans-serif" font-size="10.5" font-weight="600" fill="{{ $subInk }}" letter-spacing="4">CHEF COLLECTIVE</text>
</svg>
