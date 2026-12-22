{{--
    One experience: what it is, who it suits, how it works, related
    experiences and an enquiry button that carries the experience to /book.

    Text sources: title, subtitle, description and highlights are the
    existing experience data (editable under Services in admin). "Who it
    suits" is draft copy, hidden in production until approved. "How it works"
    is the approved homepage copy.
--}}
@extends('layouts.site')

@php
    $tones = ['saffron', 'blush', 'aubergine', 'ember'];
    $tone = $tones[max(0, (int) $service->display_order - 1) % 4];
    $dark = in_array($tone, ['aubergine', 'ember'], true);
    $suits = $service->suitsText();
    $paragraphs = array_filter(preg_split('/\R{2,}/', trim((string) $service->description)));
    $highlights = array_values(array_filter($service->highlights ?? []));
    $enquire = route('book', ['service' => $service->slug]);
@endphp

@section('title', $service->title . ' · Olami Chef Collective')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($service->description), 155))
@section('whatsapp_page', $service->title)

@push('head')
    <link rel="canonical" href="{{ route('experiences.show', $service->slug) }}">
    <meta property="og:title" content="{{ $service->title }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($service->description), 155) }}">
@endpush

@section('content')
    <x-ui.page-header
        :tone="$tone"
        :title="$service->title"
        size="lg"
        :photo="$service->photoKey()"
        :src="$service->image_url ?: null"
        :alt="$service->image_url ? $service->title : null"
        :back="['href' => route('experiences'), 'label' => 'All experiences']"
    >
        @if ($service->subtitle)
            <x-slot:intro>{{ $service->subtitle }}</x-slot:intro>
        @endif
        <x-slot:action>
            <x-ui.button :href="$enquire" :variant="$dark ? 'on-dark' : 'primary'">Enquire about {{ \Illuminate\Support\Str::lower($service->title) }}</x-ui.button>
        </x-slot:action>
    </x-ui.page-header>

    {{-- What it is --}}
    <x-ui.section tone="light" labelledby="what-title">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,4fr)_minmax(0,8fr)] lg:gap-20">
            <h2 id="what-title" class="text-display-md">What it is</h2>
            <div>
                <div class="max-w-prose space-y-5 text-lead">
                    @foreach ($paragraphs as $para)
                        <p>{{ $para }}</p>
                    @endforeach
                </div>
                @if ($highlights)
                    <h3 class="mt-12 text-display-sm">What’s included</h3>
                    <ul class="mt-6 grid gap-x-10 sm:grid-cols-2">
                        @foreach ($highlights as $item)
                            <li class="flex gap-4 border-t border-line py-4">
                                <span aria-hidden="true" class="mt-1 text-ember">&#10022;</span>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </x-ui.section>

    {{-- Who it suits (draft until approved) --}}
    @if ($suits)
        <x-ui.section tone="blush" labelledby="suits-title">
            <h2 id="suits-title" class="text-display-sm">Who it suits @if ($service->suitsIsDraft())<x-ui.draft-badge />@endif</h2>
            <p class="mt-8 max-w-4xl font-display text-display-sm leading-snug lg:text-display-md lg:leading-tight">{{ $suits }}</p>
        </x-ui.section>
    @endif

    {{-- How it works --}}
    @if ($steps->isNotEmpty())
        <x-ui.section tone="aubergine" labelledby="how-title">
            <div class="grid gap-12 lg:grid-cols-[minmax(0,4fr)_minmax(0,8fr)] lg:gap-20">
                <h2 id="how-title" class="text-display-md">How it works</h2>
                <ol class="space-y-0">
                    @foreach ($steps as $i => $step)
                        <li class="grid grid-cols-[3rem_minmax(0,1fr)] gap-6 border-t border-line-on-dark py-8 first:border-t-0 first:pt-0">
                            <span aria-hidden="true" class="font-display text-display-sm text-saffron">{{ $i + 1 }}</span>
                            <div>
                                <h3 class="text-display-sm"><span class="sr-only">Step {{ $i + 1 }}: </span>{{ $step['title'] }}</h3>
                                <p class="mt-3 text-lead text-muted-on-dark">{{ $step['body'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </x-ui.section>
    @endif

    {{-- Sample menus for this experience (approved, or drafts locally) --}}
    @if ($menus->isNotEmpty())
        <x-ui.section tone="white" labelledby="menus-title">
            <h2 id="menus-title" class="text-display-md">Sample menus</h2>
            <div class="mt-12 grid gap-8 md:grid-cols-2">
                @foreach ($menus as $menu)
                    <x-ui.menu-card :menu="$menu" />
                @endforeach
            </div>
        </x-ui.section>
    @endif

    {{-- Related experiences --}}
    @if ($related->isNotEmpty())
        <x-ui.section tone="light" labelledby="related-title">
            <h2 id="related-title" class="text-display-md">Related experiences</h2>
            <div class="mt-12 grid lg:grid-cols-3">
                @foreach ($related as $i => $other)
                    <x-ui.panel
                        :tone="['saffron', 'aubergine', 'blush'][$i % 3]"
                        :title="$other->title"
                        level="3"
                        size="sm"
                        :href="route('experiences.show', $other->slug)"
                        :cta="'See ' . \Illuminate\Support\Str::lower($other->title)"
                    >{{ $other->subtitle }}</x-ui.panel>
                @endforeach
            </div>
        </x-ui.section>
    @endif

    <x-ui.enquiry-band :service="$service" :label="'Enquire about ' . \Illuminate\Support\Str::lower($service->title)" />
@endsection
