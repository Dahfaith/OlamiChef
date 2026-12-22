{{--
    Homepage. Order: hero, dish strip, signature dishes, experiences, Chef
    Olami and team, how it works, gallery, FAQ, enquiry (footer from layout).

    Every section after the hero is left out when it has no approved content
    (see PublicController::home). Draft and [PLACEHOLDER] content only shows
    where App\Support\Content::drafts() allows it, never in production.
--}}
@extends('layouts.site')

@php
    $contact = \App\Models\SiteSetting::getValue('contact_info');
    $heroTitle = $copy['hero_title'] ?? 'Exceptional chefs. Extraordinary experiences.';
    $heroIntro = $copy['hero_intro'] ?? '';
    $description = $heroIntro ?: 'Private chefs, villa dining and culinary staffing across South Africa.';
    $structured = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => $contact['business_name'] ?? 'Olami Chef Collective',
        'url' => url('/'),
        'description' => $description,
        'areaServed' => ['@type' => 'Country', 'name' => 'South Africa'],
        'email' => ($contact['concierge_email'] ?? '') ?: null,
        'telephone' => ($contact['concierge_phone'] ?? '') ?: null,
        'sameAs' => array_values(array_filter([$contact['instagram_url'] ?? null, $contact['linkedin_url'] ?? null])) ?: null,
    ]);
    $paragraphs = fn (string $text) => array_filter(preg_split('/\R{2,}/', trim($text)));
@endphp

@section('title', 'Olami Chef Collective · Private chefs across South Africa')
@section('meta_description', $description)
@section('whatsapp_page', 'the homepage')
@section('has_hero', '1')

@push('head')
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Olami Chef Collective">
    <meta property="og:title" content="{{ $heroTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:locale" content="en_ZA">
    <meta name="twitter:card" content="summary">
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    {{-- 1. Hero --}}
    <x-ui.hero photo="prawn-curry-cutout" id="hero-title">
        {{ $heroTitle }}
        @if ($heroIntro)
            <x-slot:intro>{{ $heroIntro }}</x-slot:intro>
        @endif
        <x-slot:action><x-ui.button :href="route('book')">Plan an evening</x-ui.button></x-slot:action>
    </x-ui.hero>

    {{-- 2. Dish strip and 3. Signature dishes (approved dishes only in production) --}}
    @if ($show['dishes'])
        <x-ui.marquee :items="$dishes->pluck('name')" label="Dishes from our kitchens" />

        <x-ui.section tone="light" labelledby="dishes-title" id="dishes">
            <div data-filter-group>
                <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                    <x-ui.heading id="dishes-title">Signature dishes</x-ui.heading>
                    @if ($regions->count() > 1)
                        <x-ui.filter-pills label="Filter dishes by region" :options="$regions->all()" />
                    @endif
                </div>
                <p data-filter-status class="sr-only" aria-live="polite"></p>
                <ul data-filter-list tabindex="0" aria-label="Signature dishes. On phones, swipe or scroll sideways."
                    class="swipe-row mt-12 sm:grid sm:grid-cols-2 sm:gap-x-6 sm:gap-y-12 lg:grid-cols-3">
                    @foreach ($dishes as $dish)
                        <x-ui.dish-card
                            :name="$dish->name"
                            :photo="$dish->photo_key"
                            :image="$dish->image_path"
                            :image-alt="$dish->image_alt"
                            :region="$dish->regionLabel() ?? ($drafts ? 'Region to confirm' : null)"
                            :description="$dish->description"
                            :tags="(string) $dish->region"
                            :href="route('book', ['dish' => $dish->slug])"
                            :draft="$drafts && $dish->isDraft()"
                        />
                    @endforeach
                </ul>
                <p data-filter-empty hidden class="mt-8 text-muted">No dishes for this region yet.</p>
            </div>
        </x-ui.section>
    @endif

    {{-- 4. Experiences --}}
    @if ($show['panels'])
        <x-ui.section tone="light" labelledby="experiences-title" :class="$show['dishes'] ? 'pt-0' : ''">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <x-ui.heading id="experiences-title">Experiences</x-ui.heading>
                <a href="{{ route('experiences') }}" class="link inline-flex min-h-tap items-center self-start sm:self-auto">View all experiences</a>
            </div>
            <div class="mt-12 grid grid-cols-1 md:grid-cols-2">
                @foreach ($panels as $panel)
                    <x-ui.panel
                        :tone="$panel['tone']"
                        :title="$panel['title']"
                        :photo="$panel['photo']"
                        :href="route('experiences') . '#' . $panel['service']"
                        :cta="'See ' . \Illuminate\Support\Str::lower($panel['title'])"
                    >{{ $panel['body'] }}</x-ui.panel>
                @endforeach
            </div>
        </x-ui.section>
    @endif

    {{-- 5. Chef Olami and the team --}}
    @if ($show['story'])
        <x-ui.section tone="blush" labelledby="story-title">
            @if ($hasStory || $drafts)
                <div class="grid items-end gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-20">
                    @if ($drafts)
                        <x-ui.placeholder label="Portrait of Chef Olami (to be supplied)" class="aspect-[4/5] w-full max-w-md rounded-arch" />
                    @endif
                    <div @class(['lg:col-span-2 max-w-3xl' => ! $drafts])>
                        <h2 id="story-title" class="break-words text-display-lg">
                            {{ $story['title'] ?: ($drafts ? '[PLACEHOLDER] Heading for Chef Olami’s story' : 'Chef Olami') }}
                        </h2>
                        <div class="mt-8 max-w-prose space-y-5 text-lead">
                            @if ($hasStory)
                                @foreach ($paragraphs($story['body']) as $para)
                                    <p>{{ $para }}</p>
                                @endforeach
                            @else
                                <p>[PLACEHOLDER] Chef Olami’s story in two or three short paragraphs: where the cooking comes from, and how the collective works. To be supplied by you.</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if ($chefs->isNotEmpty() || $drafts)
                <div @class(['mt-20 lg:mt-28' => $hasStory || $drafts])>
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                        @if ($hasStory || $drafts)
                            <h3 class="text-display-sm">The team</h3>
                        @else
                            <h2 id="story-title" class="break-words text-display-lg">Meet the chefs</h2>
                        @endif
                        @if ($chefs->isNotEmpty())
                            <a href="{{ route('chefs.index') }}" class="link inline-flex min-h-tap items-center self-start sm:self-auto">Meet all the chefs</a>
                        @endif
                    </div>
                    <ul class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4">
                        @forelse ($chefs as $chef)
                            <x-ui.chef-card :chef="$chef" />
                        @empty
                            @foreach (range(1, 4) as $i)
                                <x-ui.chef-card placeholder />
                            @endforeach
                        @endforelse
                    </ul>
                </div>
            @endif
        </x-ui.section>
    @endif

    {{-- 6. How it works --}}
    @if ($show['steps'])
        <x-ui.section tone="aubergine" labelledby="steps-title">
            <x-ui.heading id="steps-title">How it works</x-ui.heading>
            <ol class="mt-14 grid gap-12 md:grid-cols-3 md:gap-10">
                @foreach ($steps as $i => $step)
                    <li class="border-t border-line-on-dark pt-8">
                        <span aria-hidden="true" class="block font-display text-display-md text-saffron">{{ $i + 1 }}</span>
                        <h3 class="mt-6 text-display-sm"><span class="sr-only">Step {{ $i + 1 }}: </span>{{ $step['title'] }}</h3>
                        <p class="mt-4 max-w-sm text-lead text-muted-on-dark">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </x-ui.section>
    @endif

    {{-- 7. Gallery (real events only; stock photos never appear here) --}}
    @if ($show['gallery'])
        <x-ui.section tone="light" labelledby="gallery-title">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <x-ui.heading id="gallery-title">Gallery</x-ui.heading>
                @if ($gallery->isNotEmpty())
                    <a href="{{ route('gallery') }}" class="link inline-flex min-h-tap items-center self-start sm:self-auto">See the full gallery</a>
                @endif
            </div>
            <ul class="mt-12 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:grid-rows-2">
                @forelse ($gallery as $i => $item)
                    <li @class(['col-span-2 lg:row-span-2' => $i === 0])>
                        <img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" loading="lazy" decoding="async"
                             @class(['h-full w-full object-cover', 'aspect-square' => $i > 0, 'aspect-[4/3] lg:aspect-auto' => $i === 0, 'rounded-arch' => $i === 0])>
                    </li>
                @empty
                    @foreach (range(0, 4) as $i)
                        <li @class(['col-span-2 lg:row-span-2' => $i === 0])>
                            <x-ui.placeholder label="Photo from a real Olami event"
                                :class="'h-full w-full ' . ($i === 0 ? 'aspect-[4/3] rounded-arch lg:aspect-auto' : 'aspect-square')" />
                        </li>
                    @endforeach
                @endforelse
            </ul>
        </x-ui.section>
    @endif

    {{-- 8. FAQ --}}
    @if ($show['faqs'])
        <x-ui.section tone="white" labelledby="faq-title">
            <div class="grid gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-20">
                <x-ui.heading id="faq-title">Questions</x-ui.heading>
                <div>
                    @foreach ($faqs as $faq)
                        <x-ui.faq-item :question="$faq->question">
                            @if (filled($faq->answer))
                                @foreach ($paragraphs($faq->answer) as $para)
                                    <p @class(['mt-4' => ! $loop->first])>{{ $para }}</p>
                                @endforeach
                            @else
                                <p>[PLACEHOLDER] Answer to come from Chef Olami.</p>
                            @endif
                        </x-ui.faq-item>
                    @endforeach
                </div>
            </div>
        </x-ui.section>
    @endif

    {{-- 9. Enquiry: links to the existing /book form, carrying the experience --}}
    <x-ui.section tone="ember" labelledby="enquiry-title">
        <h2 id="enquiry-title" class="max-w-5xl text-display-lg">{{ $copy['enquiry_title'] ?? 'What are we celebrating?' }}</h2>
        @if ($services->isNotEmpty())
            <p class="mt-8 max-w-prose text-lead">Choose an experience to start your enquiry.</p>
            <ul class="mt-8 flex flex-wrap gap-3" aria-label="Experiences">
                @foreach ($services as $service)
                    <li>
                        <a href="{{ route('book', ['service' => $service->slug]) }}"
                           class="inline-flex min-h-tap items-center rounded-full border-2 border-light/70 px-5 font-semibold transition-colors duration-250 hover:border-light hover:bg-light hover:text-ember">
                            {{ $service->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <x-ui.button :href="route('book')" variant="on-dark" class="mt-12">Plan an evening</x-ui.button>
    </x-ui.section>
@endsection
