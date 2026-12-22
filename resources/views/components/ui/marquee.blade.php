{{--
    Slow moving strip of names (e.g. dishes). Pauses on hover, on focus and
    with its pause button; stands still for prefers-reduced-motion.
    The pause button has its own column at the left end, so it never covers
    the names, and the floating WhatsApp button (bottom right) never covers it.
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
        {{ $attributes->class(["marquee tone-{$tone} flex items-stretch"]) }}
    >
        <h2 class="sr-only">{{ $label }}</h2>

        <div data-marquee-controls hidden @class([
            'flex shrink-0 items-center order-first border-r px-2 sm:px-6',
            'border-line-on-dark' => $isDark,
            'border-line' => ! $isDark,
        ])>
            <button
                type="button"
                data-marquee-toggle
                aria-pressed="false"
                @class([
                    'inline-flex min-h-tap min-w-tap items-center justify-center rounded-full border-2 px-3 text-sm font-semibold sm:px-4 transition-colors duration-250',
                    'border-light/60 text-light hover:border-light' => $isDark,
                    'border-aubergine text-aubergine' => ! $isDark,
                ])
            >
                <span data-label>Pause</span><span class="sr-only"> moving list</span>
            </button>
        </div>


        <div data-marquee-viewport class="min-w-0 flex-1 overflow-hidden py-6 sm:py-8">
            <div class="marquee-track">
                @foreach ([false, true] as $isCopy)
                    <ul
                        class="flex shrink-0 items-center"
                        @if ($isCopy) aria-hidden="true" data-marquee-copy @endif
                    >
                        @foreach ($items as $item)
                            <li class="flex items-center whitespace-nowrap font-display text-lg leading-tight sm:text-5xl">
                                <span class="px-3 sm:px-10">{{ $item }}</span>
                                <span aria-hidden="true" @class(['text-xl sm:text-2xl', 'text-saffron' => $isDark, 'text-ember' => ! $isDark])>&#10022;</span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>

    </div>
@endif
