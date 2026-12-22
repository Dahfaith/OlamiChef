@extends('layouts.site')

@section('title', 'Design system | Olami Chef Collective')

@php
    use App\Support\Format;

    $colours = [
        ['name' => 'Aubergine', 'token' => 'aubergine', 'hex' => '#2A1526', 'use' => 'Text, dark sections', 'tone' => 'aubergine', 'pair' => 'Light text 15.6:1'],
        ['name' => 'Saffron', 'token' => 'saffron', 'hex' => '#F0A63A', 'use' => 'Hero, highlights', 'tone' => 'saffron', 'pair' => 'Aubergine text 8.3:1'],
        ['name' => 'Ember', 'token' => 'ember', 'hex' => '#B5371F', 'use' => 'Main buttons', 'tone' => 'ember', 'pair' => 'White text 5.9:1'],
        ['name' => 'Blush', 'token' => 'blush', 'hex' => '#F3C9CF', 'use' => 'Soft sections', 'tone' => 'blush', 'pair' => 'Aubergine text 11.4:1'],
        ['name' => 'Light', 'token' => 'light', 'hex' => '#FBF4F1', 'use' => 'Page background', 'tone' => 'light', 'pair' => 'Aubergine text 15.6:1'],
    ];

    $regions = [
        'west-coast' => 'West Coast',
        'winelands' => 'Winelands',
        'karoo' => 'Karoo',
        'kwazulu-natal' => 'KwaZulu-Natal',
    ];

    // Drafts: "Draft – confirm with Chef Olami". Shown locally and on preview only.
    $sampleDishes = [
        ['name' => 'Durban-style prawn curry', 'region' => 'kwazulu-natal', 'photo' => 'prawn-curry-rice', 'description' => 'Draft – confirm with Chef Olami.'],
        ['name' => 'Durban samoosas', 'region' => 'kwazulu-natal', 'photo' => 'samosas-green-chilli', 'description' => 'Draft – confirm with Chef Olami.'],
        ['name' => 'Braai-glazed ribs', 'region' => null, 'photo' => 'grilled-ribs-board', 'description' => 'Draft – confirm with Chef Olami. Region to confirm.'],
        ['name' => 'Braaied snoek, apricot glaze', 'region' => 'west-coast', 'photo' => null, 'description' => 'Draft – confirm with Chef Olami.'],
        ['name' => 'Pinotage-braised short rib', 'region' => 'winelands', 'photo' => null, 'description' => 'Draft – confirm with Chef Olami.'],
        ['name' => 'Slow-roasted Karoo lamb', 'region' => 'karoo', 'photo' => null, 'description' => 'Draft – confirm with Chef Olami.'],
    ];
@endphp

@section('content')
    {{-- Intro: the hero pattern. Headline full width, bowl rising from the bottom edge. --}}
    <section class="tone-saffron relative overflow-hidden" aria-labelledby="sg-title">
        <div class="container-page pt-section">
            <p class="eyebrow mb-6">Stage 1 · Design system · Local only</p>
            <h1 id="sg-title" class="text-display-xl">Exceptional chefs. Extraordinary experiences.</h1>
            <div class="mt-10 grid items-end gap-10 lg:mt-14 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                <div class="pb-4 lg:pb-section">
                    <p class="max-w-prose text-lead">Every token and component used in the redesign. This page only exists when the site runs locally.</p>
                    <x-ui.button href="#components" class="mt-8">Plan an evening</x-ui.button>
                </div>
                <x-ui.arch-image
                    photo="prawn-curry-cutout"
                    shape="none"
                    ratio="natural"
                    eager
                    sizes="(min-width: 1024px) 55vw, 92vw"
                    class="translate-y-[16%] justify-self-center drop-shadow-[0_28px_36px_rgb(42_21_38/0.28)] lg:justify-self-end"
                />
            </div>
        </div>
    </section>

    {{-- Colours --}}
    <x-ui.section tone="light" labelledby="sg-colours">
        <x-ui.heading id="sg-colours" eyebrow="Tokens" size="md">Colour</x-ui.heading>
        <ul class="mt-12 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($colours as $c)
                <li class="tone-{{ $c['tone'] }} flex min-h-56 flex-col justify-between border border-line p-6">
                    <span class="font-display text-3xl">{{ $c['name'] }}</span>
                    <span class="space-y-1 text-sm">
                        <span class="block font-semibold">{{ $c['hex'] }} · {{ $c['token'] }}</span>
                        <span class="block">{{ $c['use'] }}</span>
                        <span class="block">{{ $c['pair'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
        <div class="mt-8 max-w-3xl space-y-2 text-muted">
            <p><strong class="text-aubergine">Muted text</strong> #6B5563 on light (6.2:1) and blush (4.5:1); #C9B8C3 on aubergine (9.0:1).</p>
            <p><strong class="text-aubergine">Never pair:</strong> ember on saffron, aubergine on ember, saffron on ember (all 2.9:1). Ember on blush is for large headings only (4.0:1).</p>
        </div>
    </x-ui.section>

    {{-- Type --}}
    <x-ui.section tone="white" labelledby="sg-type">
        <x-ui.heading id="sg-type" eyebrow="Tokens" size="md">Type</x-ui.heading>
        <div class="mt-12 space-y-12">
            <div>
                <p class="eyebrow mb-3 text-muted">display-xl · Young Serif · 44px phone → 130px desktop</p>
                <p class="font-display text-display-xl">Extraordinary</p>
            </div>
            <div>
                <p class="eyebrow mb-3 text-muted">display-lg · 38 → 88px</p>
                <p class="font-display text-display-lg">Signature dishes</p>
            </div>
            <div>
                <p class="eyebrow mb-3 text-muted">display-md · 32 → 64px</p>
                <p class="font-display text-display-md">How it works</p>
            </div>
            <div>
                <p class="eyebrow mb-3 text-muted">display-sm · 24 → 36px</p>
                <p class="font-display text-display-sm">A long table in the Winelands</p>
            </div>
            <div class="grid gap-10 lg:grid-cols-2">
                <div>
                    <p class="eyebrow mb-3 text-muted">lead · Instrument Sans · 18 → 22px</p>
                    <p class="text-lead">We bring the chef, the menu and the quiet service. You keep the table.</p>
                </div>
                <div>
                    <p class="eyebrow mb-3 text-muted">body · Instrument Sans · 16px</p>
                    <p>Tell us the date, where you are and who's coming. We'll come back to you with a chef and a menu that suits the evening, and a clear quote in rand.</p>
                </div>
            </div>
            <div>
                <p class="eyebrow mb-3 text-muted">Formats</p>
                <p>{{ Format::rand(12500) }} · {{ Format::date('2026-12-23') }} · {{ Format::dateTime('2026-12-23 16:30:00') }} (16:30 UTC shown in Johannesburg time)</p>
            </div>
        </div>
    </x-ui.section>

    {{-- Buttons and links --}}
    <x-ui.section tone="light" labelledby="components" id="components">
        <x-ui.heading id="sg-buttons" eyebrow="Components" size="md">Buttons</x-ui.heading>
        <div class="mt-12 grid gap-6 lg:grid-cols-2">
            <div class="flex flex-wrap items-center gap-4 border border-line p-8">
                <x-ui.button href="#">Plan an evening</x-ui.button>
                <x-ui.button href="#" variant="secondary">View all experiences</x-ui.button>
                <x-ui.button href="#" size="sm">Small</x-ui.button>
                <a href="#" class="link inline-flex min-h-tap items-center">Text link</a>
            </div>
            <div class="tone-aubergine flex flex-wrap items-center gap-4 p-8">
                <x-ui.button href="#" variant="on-dark">Plan an evening</x-ui.button>
                <x-ui.button href="#" variant="ghost-on-dark">Meet the chefs</x-ui.button>
            </div>
        </div>
        <p class="mt-6 text-muted">All buttons are pills, at least 48px tall. One primary button per section. Press Tab to see the focus ring.</p>
    </x-ui.section>

    {{-- Images --}}
    <x-ui.section tone="blush" labelledby="sg-images">
        <x-ui.heading id="sg-images" eyebrow="Components" size="md">Arched images</x-ui.heading>
        <div class="mt-12 grid grid-cols-2 gap-6 lg:grid-cols-4">
            <x-ui.arch-image placeholder="Plated dish photo" />
            <x-ui.arch-image placeholder="Chef Olami portrait" shape="arch-sm" ratio="3/4" />
            <x-ui.arch-image placeholder="Event photo" shape="square" ratio="1/1" />
            <x-ui.arch-image placeholder="Team portrait" shape="circle" ratio="1/1" />
        </div>
        <p class="mt-6 max-w-prose">Shapes shown with placeholders. Missing photos show a labelled placeholder locally. In production the label is never shown, and the pre-launch check fails if any placeholder is still on a page.</p>
    </x-ui.section>

    {{-- Strip --}}
    <x-ui.marquee
        label="Sample dish names"
        :items="collect($sampleDishes)->pluck('name')->all()"
    />

    {{-- Panels --}}
    <x-ui.section tone="light" labelledby="sg-panels">
        <x-ui.heading id="sg-panels" eyebrow="Components" size="md">Colour panels</x-ui.heading>
        <div class="mt-12 grid grid-cols-1 md:grid-cols-2">
            <x-ui.panel tone="saffron" title="Private dining" href="#" cta="See private dining" photo="home-kitchen-cooking">Sample copy for the panel.</x-ui.panel>
            <x-ui.panel tone="aubergine" title="Celebrations" href="#" cta="See celebrations">Sample copy for the panel.</x-ui.panel>
            <x-ui.panel tone="blush" title="Villa residencies" href="#" cta="See villa stays">Sample copy for the panel.</x-ui.panel>
            <x-ui.panel tone="ember" title="Private chef placement" href="#" cta="See placements" photo="salmon-quinoa-bowl">Sample copy for the panel.</x-ui.panel>
        </div>
    </x-ui.section>

    {{-- Filter + dish cards --}}
    <x-ui.section tone="white" labelledby="sg-dishes">
        <div data-filter-group>
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <x-ui.heading id="sg-dishes" eyebrow="Components" size="md">Filter and dish cards</x-ui.heading>
                <x-ui.filter-pills label="Filter dishes by region" :options="$regions" />
            </div>
            <p data-filter-status class="sr-only" aria-live="polite"></p>
            <ul data-filter-list class="mt-12 grid grid-cols-1 gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($sampleDishes as $dish)
                    <x-ui.dish-card
                        :name="$dish['name']"
                        :photo="$dish['photo']"
                        :region="$dish['region'] ? $regions[$dish['region']] : 'Region to confirm'"
                        :description="$dish['description']"
                        :tags="(string) $dish['region']"
                        href="#"
                        draft
                    />
                @endforeach
            </ul>
            <p data-filter-empty hidden class="mt-8 text-muted">No dishes for this region yet.</p>
        </div>
    </x-ui.section>

    {{-- Form fields --}}
    <x-ui.section tone="light" labelledby="sg-forms">
        <x-ui.heading id="sg-forms" eyebrow="Components" size="md">Form fields</x-ui.heading>
        <form class="mt-12 grid max-w-3xl gap-6 sm:grid-cols-2" onsubmit="return false">
            <x-ui.field name="sg_name" label="Your name" required autocomplete="name" />
            <x-ui.field name="sg_email" label="Email" type="email" required autocomplete="email" value="not-an-email" error="Please enter an email address we can reply to." />
            <x-ui.field name="sg_experience" label="Experience" type="select" required :options="['private-dining' => 'Private dining', 'celebrations' => 'Celebrations']" />
            <x-ui.field name="sg_guests" label="Number of guests" type="number" min="1" inputmode="numeric" hint="A rough number is fine." />
            <x-ui.field name="sg_notes" label="Allergies and dietary needs" type="textarea" class="sm:col-span-2" hint="List every allergy, even mild ones." />
            <div class="sm:col-span-2">
                <x-ui.button type="submit">Send request</x-ui.button>
            </div>
        </form>
    </x-ui.section>

    {{-- FAQ --}}
    <x-ui.section tone="blush" labelledby="sg-faq">
        <div class="grid gap-12 lg:grid-cols-[1fr_1.4fr]">
            <x-ui.heading id="sg-faq" eyebrow="Components" size="md">FAQ</x-ui.heading>
            <div>
                <x-ui.faq-item question="Can you cook for allergies?" open>Sample answer. The real answers come from you in Stage 2.</x-ui.faq-item>
                <x-ui.faq-item question="Which areas do you travel to?">Sample answer.</x-ui.faq-item>
                <x-ui.faq-item question="What do you need from my kitchen?">Sample answer.</x-ui.faq-item>
            </div>
        </div>
    </x-ui.section>

    {{-- WhatsApp preview (fixed button uses the admin number when set) --}}
    <x-ui.section tone="aubergine" labelledby="sg-wa">
        <x-ui.heading id="sg-wa" eyebrow="Components" size="md">WhatsApp button</x-ui.heading>
        <p class="mt-6 max-w-prose text-lead text-muted-on-dark">Fixed to the corner on every page. It opens a chat that names the page being viewed, and is hidden until a WhatsApp number is set in admin. A sample number is used below.</p>
        <div class="relative mt-10 h-24">
            <x-ui.whatsapp-button number="+27000000000" page="Design system" class="!absolute !bottom-0 !left-0 !right-auto" />
        </div>
    </x-ui.section>
@endsection
