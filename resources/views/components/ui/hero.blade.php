{{--
    Saffron hero: huge headline, one short line, one button, and a dish
    rising from the bottom edge.

    <x-ui.hero photo="prawn-curry-cutout" id="hero-title">
        Exceptional chefs. Extraordinary experiences.
        <x-slot:intro>One short line.</x-slot:intro>
        <x-slot:action><x-ui.button href="/book">Plan an evening</x-ui.button></x-slot:action>
    </x-ui.hero>

    Phones: the dish sits below the button. Desktop (lg+): the dish moves up
    beside the text on the right, so headline, text and button stay above the
    fold at 1366x768. The dish is never shown larger than its original size.
--}}
@props([
    'photo' => null,
    'id' => 'hero-title',
    'intro' => null,
    'action' => null,
])
<section data-hero {{ $attributes->class('tone-saffron relative overflow-hidden') }} aria-labelledby="{{ $id }}">
    <div class="container-page relative pt-12 lg:pb-16 lg:pt-14">
        <h1 id="{{ $id }}" class="relative z-10 text-display-xl">{{ $slot }}</h1>

        <div class="relative z-10 mt-6 max-w-prose lg:mt-8 lg:max-w-[32rem]">
            @if ($intro)
                <p class="text-lead">{{ $intro }}</p>
            @endif
            @if ($action)
                <div class="mt-8">{{ $action }}</div>
            @endif
        </div>

        @if ($photo)
            <div data-hero-dish class="mt-10 sm:ml-auto sm:max-w-[30rem] lg:absolute lg:bottom-0 lg:right-gutter lg:mt-0 lg:w-[min(42vw,785px)] lg:max-w-none">
                <x-ui.arch-image
                    :photo="$photo"
                    shape="none"
                    ratio="natural"
                    eager
                    sizes="(min-width: 1024px) min(42vw, 785px), (min-width: 640px) 30rem, 92vw"
                    class="translate-y-[16%] drop-shadow-[0_28px_36px_rgb(42_21_38/0.28)] lg:translate-y-[14%]"
                />
            </div>
        @endif
    </div>
</section>
