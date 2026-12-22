{{--
    Chefs. With no published chefs the page is left out of menus and the
    sitemap (noindex), and a visitor who arrives directly gets an enquiry
    route instead. Locally, labelled placeholder cards show the layout.
--}}
@extends('layouts.site')

@section('title', 'Chefs · Olami Chef Collective')
@section('meta_description', 'Meet the chefs of Olami Chef Collective.')
@section('whatsapp_page', 'the chefs page')

@unless ($hasChefs)
    @push('head')<meta name="robots" content="noindex">@endpush
@endunless

@section('content')
    <x-ui.page-header tone="aubergine" title="Chefs" />

    <x-ui.section tone="light" labelledby="chef-list-title">
        @if ($hasChefs)
            <h2 id="chef-list-title" class="sr-only">Our chefs</h2>
            @if ($cuisines->count() > 1)
                <nav aria-label="Filter chefs by cuisine" class="mb-12 flex flex-wrap gap-3">
                    @foreach (collect(['All'])->concat($cuisines) as $cuisine)
                        <a href="{{ $cuisine === 'All' ? route('chefs.index') : route('chefs.index', ['cuisine' => $cuisine]) }}"
                           class="pill" @if ($selectedCuisine === $cuisine) aria-current="page" @endif>{{ $cuisine }}</a>
                    @endforeach
                </nav>
            @endif
            @if ($chefs->isEmpty())
                <p class="text-lead">No chefs for this cuisine yet. <a href="{{ route('chefs.index') }}" class="link">See all chefs</a>.</p>
            @else
                <ul class="grid grid-cols-2 gap-x-4 gap-y-12 sm:gap-x-6 lg:grid-cols-4">
                    @foreach ($chefs as $chef)
                        <x-ui.chef-card :chef="$chef" />
                    @endforeach
                </ul>
            @endif
        @elseif ($drafts)
            <h2 id="chef-list-title" class="sr-only">Our chefs</h2>
            <ul class="grid grid-cols-2 gap-x-4 gap-y-12 sm:gap-x-6 lg:grid-cols-4">
                @foreach (range(1, 4) as $i)
                    <x-ui.chef-card placeholder />
                @endforeach
            </ul>
        @else
            <x-ui.empty-state id="chef-list-title" title="Chef profiles are on their way">
                <p>Tell us about your evening and we’ll suggest a chef for you.</p>
            </x-ui.empty-state>
        @endif
    </x-ui.section>

    @if ($hasChefs || $drafts)
        <x-ui.enquiry-band title="Not sure which chef? We’ll suggest one." />
    @endif
@endsection
