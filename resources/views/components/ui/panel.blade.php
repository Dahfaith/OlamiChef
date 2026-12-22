{{--
    Square colour panel, e.g. for the four experiences.
    <x-ui.panel tone="saffron" href="/experiences/private-dining" photo="home-kitchen-cooking">
        <x-slot:title>Private dining</x-slot:title>
        Multi-course evenings at home.
    </x-ui.panel>
    When href is set the whole panel is one link (title is the accessible name).
--}}
@props([
    'tone' => 'saffron',
    'href' => null,
    'title' => null,
    'cta' => null,
    'photo' => null,
    'level' => 3,
])
@php
    $tag = 'h' . max(2, min(4, (int) $level));
    $isDark = in_array($tone, ['aubergine', 'ember'], true);
@endphp
<article {{ $attributes->class([
    "tone-{$tone} group relative flex min-h-[22rem] flex-col justify-between gap-10 p-8 sm:p-10 lg:min-h-[28rem] lg:p-12",
]) }}>
    @if ($title)
        <{{ $tag }} class="text-display-md">
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $title }}</a>
            @else
                {{ $title }}
            @endif
        </{{ $tag }}>
    @endif

    @if ($photo)
        <x-ui.arch-image :photo="$photo" ratio="4/5" sizes="(min-width: 1024px) 18rem, 14rem" class="w-full max-w-[14rem] self-end lg:max-w-[18rem]" />
    @endif

    <div class="space-y-6">
        <div @class(['max-w-md text-lead', 'text-light/90' => $tone === 'aubergine'])>{{ $slot }}</div>
        @if ($href && $cta)
            <span aria-hidden="true" @class([
                'inline-flex items-center gap-3 font-semibold transition-transform duration-250 ease-soft group-hover:translate-x-1',
            ])>
                {{ $cta }}
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 10h12m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        @endif
    </div>

    {{-- Keyboard focus ring for the whole panel when its link is focused. --}}
    @if ($href)
        <span aria-hidden="true" @class([
            'pointer-events-none absolute inset-2 hidden border-[3px] group-has-[:focus-visible]:block',
            'border-saffron' => $isDark,
            'border-aubergine' => ! $isDark,
        ])></span>
    @endif
</article>
