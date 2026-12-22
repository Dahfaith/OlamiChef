{{--
    Square colour panel, e.g. for the four experiences.
    <x-ui.panel tone="saffron" title="Private dining" href="/experiences/private-dining" cta="See private dining" photo="home-kitchen-cooking">
        Multi-course evenings at home.
    </x-ui.panel>

    Two versions:
    - With photo: title across the full width, then text on the left and an
      arched photo on the right (from 768px). Phones stack title / photo /
      text. Lay panels out one per row below 1280px (xl:grid-cols-2), so a
      panel is never too narrow for the photo beside its text.
    - Text only: larger title with larger text directly under it, and the
      link pinned to the bottom, so a panel stretched to match a photo panel
      beside it has no hole between title and text. On phones it is only as
      tall as its content.
    When href is set the whole panel is one link (the title is its name).
--}}
@props([
    'tone' => 'saffron',
    'href' => null,
    'title' => null,
    'cta' => null,
    'photo' => null,
    'level' => 3,
    'size' => 'lg', // lg, or sm for three across (related experiences)
])
@php
    $tag = 'h' . max(2, min(4, (int) $level));
    $isDark = in_array($tone, ['aubergine', 'ember'], true);
    $hasPhoto = filled($photo);
    $small = $size === 'sm';
@endphp
<article data-panel {{ $attributes->class([
    "tone-{$tone} group relative p-8 sm:p-10 lg:p-12",
    'grid gap-8 md:grid-cols-[minmax(0,1fr)_13rem] md:grid-rows-[auto_1fr] md:gap-x-10 md:gap-y-8 xl:grid-cols-[minmax(0,1fr)_40%] xl:gap-x-8' => $hasPhoto,
    'flex flex-col' => ! $hasPhoto,
    'xl:min-h-[28rem]' => ! $hasPhoto && ! $small,
]) }}>
    @if ($title)
        <{{ $tag }} @class([
            'text-display-md md:col-start-1 md:row-start-1 xl:col-span-2' => $hasPhoto,
            'text-display-md xl:text-display-lg' => ! $hasPhoto && ! $small,
            'text-display-sm' => ! $hasPhoto && $small,
        ])>
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $title }}</a>
            @else
                {{ $title }}
            @endif
        </{{ $tag }}>
    @endif

    @if ($hasPhoto)
        <x-ui.arch-image
            :photo="$photo"
            ratio="4/5"
            sizes="(min-width: 768px) 18rem, 14rem"
            class="w-full max-w-[14rem] justify-self-end md:col-start-2 md:row-span-2 md:row-start-1 md:max-w-[13rem] md:self-start xl:row-span-1 xl:row-start-2 xl:max-w-[18rem] xl:self-end"
        />
    @endif

    <div @class([
        'space-y-6 md:col-start-1 md:row-start-2 md:self-end' => $hasPhoto,
        'mt-5 flex flex-1 flex-col gap-8 sm:mt-6 sm:gap-10 lg:mt-8' => ! $hasPhoto,
    ])>
        <div data-panel-body @class([
            'max-w-xl text-lead md:text-2xl md:leading-snug xl:max-w-md xl:text-lead' => $hasPhoto,
            'max-w-xl text-xl leading-snug sm:text-2xl lg:text-[1.75rem] lg:leading-[1.3]' => ! $hasPhoto && ! $small,
            'text-lead' => ! $hasPhoto && $small,
            'text-light/90' => $tone === 'aubergine',
        ])>{{ $slot }}</div>
        @if ($href && $cta)
            <span data-panel-cta aria-hidden="true" @class(["inline-flex items-center gap-3 self-start font-semibold transition-transform duration-250 ease-soft group-hover:translate-x-1", "mt-auto" => ! $hasPhoto])>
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
