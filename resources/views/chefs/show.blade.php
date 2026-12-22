{{--
    Chef profile: portrait, speciality, region, sample menus and photos.
    Everything shown comes from the chef's admin record; empty parts are
    left out. Years of experience show only when entered.
--}}
@extends('layouts.site')

@php
    $specialties = array_values(array_filter($chef->specialties ?? []));
    $cuisines = array_values(array_filter($chef->cuisine_expertise ?? []));
    $paragraphs = fn (?string $t) => array_filter(preg_split('/\R{2,}/', trim((string) $t)));
    $facts = array_filter([
        'Speciality' => $specialties ? implode(', ', $specialties) : null,
        'Cuisine' => $cuisines ? implode(', ', $cuisines) : null,
        'Region' => $chef->regionLabel(),
        'Experience' => $chef->experience_years > 0 ? $chef->experience_years . '+ years' : null,
    ]);
@endphp

@section('title', $chef->name . ' · Olami Chef Collective')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($chef->bio), 155))
@section('whatsapp_page', $chef->name . '’s profile')

@section('content')
    <section class="tone-blush" aria-labelledby="chef-title">
        <div class="container-page grid gap-12 pb-section pt-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-end lg:gap-20 lg:pt-16">
            <div class="max-w-md">
                @if (filled($chef->photo_url))
                    <x-ui.arch-image :src="$chef->photo_url" :alt="'Portrait of ' . $chef->name" ratio="4/5" eager sizes="(min-width: 1024px) 28rem, 90vw" />
                @else
                    <div aria-hidden="true" class="tone-saffron flex aspect-[4/5] items-center justify-center rounded-arch font-display text-display-xl">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($chef->name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div>
                <a href="{{ route('chefs.index') }}" class="link mb-8 inline-flex min-h-tap items-center gap-2"><span aria-hidden="true">&larr;</span> All chefs</a>
                <h1 id="chef-title" class="break-words text-display-lg">{{ $chef->name }}</h1>
                @if ($chef->title)
                    <p class="mt-4 text-lead">{{ $chef->title }}</p>
                @endif
                @if ($facts)
                    <dl class="mt-10 grid gap-x-10 border-t-2 border-aubergine sm:grid-cols-2">
                        @foreach ($facts as $label => $value)
                            <div class="border-b border-aubergine/30 py-4">
                                <dt class="text-sm font-semibold">{{ $label }}</dt>
                                <dd class="mt-1 font-display text-xl">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
                <x-ui.button :href="route('book', ['chef' => $chef->id])" class="mt-10">Request this chef</x-ui.button>
            </div>
        </div>
    </section>

    @if (filled($chef->bio) || filled($chef->background))
        <x-ui.section tone="light" labelledby="bio-title">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,4fr)_minmax(0,8fr)] lg:gap-20">
                <h2 id="bio-title" class="text-display-md">About {{ \Illuminate\Support\Str::before($chef->name, ' ') }}</h2>
                <div class="max-w-prose space-y-5 text-lead">
                    @foreach ($paragraphs($chef->bio) as $p)
                        <p>{{ $p }}</p>
                    @endforeach
                    @foreach ($paragraphs($chef->background) as $p)
                        <p>{{ $p }}</p>
                    @endforeach
                </div>
            </div>
        </x-ui.section>
    @endif

    @if ($menus->isNotEmpty())
        <x-ui.section tone="white" labelledby="chef-menus-title">
            <h2 id="chef-menus-title" class="text-display-md">Sample menus</h2>
            <div class="mt-12 grid gap-8 md:grid-cols-2">
                @foreach ($menus as $menu)
                    <x-ui.menu-card :menu="$menu" />
                @endforeach
            </div>
        </x-ui.section>
    @endif

    @if ($photos->isNotEmpty())
        <x-ui.section tone="light" labelledby="chef-photos-title">
            <h2 id="chef-photos-title" class="text-display-md">From {{ \Illuminate\Support\Str::before($chef->name, ' ') }}’s kitchen</h2>
            <ul class="mt-12 grid grid-cols-2 gap-4 lg:grid-cols-3">
                @foreach ($photos as $photo)
                    <li><img src="{{ $photo->image_url }}" alt="{{ $photo->alt_text }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover"></li>
                @endforeach
            </ul>
        </x-ui.section>
    @endif

    <x-ui.enquiry-band :chef="$chef" label="Request this chef" :title="'Cooking with ' . \Illuminate\Support\Str::before($chef->name, ' ') . '?'" />
@endsection
