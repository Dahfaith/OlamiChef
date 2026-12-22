{{--
    Slow moving strip of names (e.g. dishes). Pauses on hover, on focus and
    with its pause button; stands still for prefers-reduced-motion.
    Renders nothing when there are no items.
    <x-ui.marquee :items="['Snoek with apricot glaze', 'Karoo lamb']" label="Dishes we cook" />
--}}
@props([
    'items' => [],
    'label' => 'Featured dishes',
    'tone' => 'aubergine',
    'duration' => 60,
])
@php
    $items = collect($items)->filter()->values();
    $isDark = in_array($tone, ['aubergine', 'ember'], true);
@endphp

@if ($items->isNotEmpty())
    <div
        data-marquee
        style="--marquee-duration: {{ (int) $duration }}s"
        {{ $attributes->class(["marquee tone-{$tone} relative overflow-hidden py-6 sm:py-8"]) }}
    >
        <h2 class="sr-only">{{ $label }}</h2>
        <div class="marquee-track">
            @foreach ([false, true] as $isCopy)
                <ul
                    class="flex shrink-0 items-center"
                    @if ($isCopy) aria-hidden="true" data-marquee-copy @endif
                >
                    @foreach ($items as $item)
                        <li class="flex items-center whitespace-nowrap font-display text-3xl sm:text-5xl">
                            <span class="px-6 sm:px-10">{{ $item }}</span>
                            <span aria-hidden="true" @class(['text-xl sm:text-2xl', 'text-saffron' => $isDark, 'text-ember' => ! $isDark])>&#10022;</span>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>

        <div data-marquee-controls hidden @class([
            'absolute inset-y-0 right-0 flex items-center bg-gradient-to-l to-transparent pl-16 pr-2 sm:pr-4',
            'from-aubergine via-aubergine' => $isDark,
            'from-light via-light' => ! $isDark,
        ])>
            <button
                type="button"
                data-marquee-toggle
                aria-pressed="false"
                @class([
                    'inline-flex min-h-tap min-w-tap items-center justify-center rounded-full border-2 px-4 text-sm font-semibold',
                    'border-light/60 text-light hover:border-light' => $isDark,
                    'border-aubergine text-aubergine' => ! $isDark,
                ])
            >
                <span data-label>Pause</span><span class="sr-only"> moving list</span>
            </button>
        </div>
    </div>
@endif
