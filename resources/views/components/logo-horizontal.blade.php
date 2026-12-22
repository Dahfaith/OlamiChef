@props(['variant' => 'light', 'class' => 'h-9 sm:h-10 w-auto'])
@php
    $primaryInk = $variant === 'dark' ? '#FFFFFF' : '#18181B';
    $subInk = $variant === 'dark' ? 'rgba(255,255,255,0.85)' : '#64748B';
    $sealBg = $variant === 'dark' ? '#FFFFFF' : '#F26422';
    $sealText = $variant === 'dark' ? '#F26422' : '#FFFFFF';
@endphp
<svg viewBox="0 0 320 60" class="{{ $class }}" aria-label="Olami Chef Collective" role="img">
    <g transform="translate(28, 30)">
        <circle cx="0" cy="0" r="22" fill="{{ $sealBg }}" />
        <text x="-5" y="5" text-anchor="middle" font-family="Georgia, serif" font-size="16" font-weight="600" fill="{{ $sealText }}">O</text>
        <text x="6" y="7" text-anchor="middle" font-family="Georgia, serif" font-size="15" font-weight="600" fill="{{ $sealText }}" font-style="italic">C</text>
    </g>
    <text x="64" y="31" font-family="'Plus Jakarta Sans', sans-serif" font-size="20" font-weight="700" fill="{{ $primaryInk }}" letter-spacing="4">OLAMI</text>
    <text x="65" y="45" font-family="'Plus Jakarta Sans', sans-serif" font-size="9" font-weight="600" fill="{{ $subInk }}" letter-spacing="2.8">CHEF COLLECTIVE</text>
</svg>
